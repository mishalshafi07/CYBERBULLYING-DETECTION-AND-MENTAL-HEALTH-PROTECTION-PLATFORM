<?php
require_once 'includes/db.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

/**
 * Maps a raw 0.0–1.0 score to the CyberShield severity bands:
 *   0%        → Safe / Good content
 *   30–50%    → Mild
 *   50–70%    → Moderate
 *   80–100%   → Severe
 */
function cybershield_band_score(float $raw): float
{
    if ($raw <= 0.05) {
        return 0.0;                                                  // Safe
    } elseif ($raw <= 0.50) {
        return round(30.0 + ($raw / 0.50) * 20.0, 1);               // 30–50%
    } elseif ($raw <= 0.70) {
        return round(50.0 + (($raw - 0.50) / 0.20) * 20.0, 1);     // 50–70%
    } else {
        return round(80.0 + (($raw - 0.70) / 0.30) * 20.0, 1);     // 80–100%
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($_POST['message_text'])) {
    $user_id = $_SESSION['user_id'];
    $message_text = trim($_POST['message_text']);

    // 1. Log the message
    $stmt = $pdo->prepare("INSERT INTO messages (user_id, message_text) VALUES (?, ?)");
    $stmt->execute([$user_id, $message_text]);
    $message_id = $pdo->lastInsertId();

    // ═══════════════════════════════════════════════════════════════════
    // 2. NEURAL ENGINE — Gemini AI Analysis (Direct PHP Integration)
    //    No Python server required. Calls Google Gemini API directly.
    // ═══════════════════════════════════════════════════════════════════

    $result = null;
    $analysis_mode = 'local'; // tracks which engine was used

    // ── STABILITY CACHE: Check if exact text was already analyzed ──
    $cache_stmt = $pdo->prepare("
        SELECT ar.* 
        FROM analysis_results ar 
        JOIN messages m ON ar.message_id = m.message_id 
        WHERE m.message_text = ? 
        ORDER BY ar.analyzed_at DESC 
        LIMIT 1
    ");
    $cache_stmt->execute([$message_text]);
    $cached_result = $cache_stmt->fetch(PDO::FETCH_ASSOC);

    if ($cached_result) {
        $result = $cached_result;
        // Decode matched keywords to array since it's stored as JSON
        if (is_string($result['matched_keywords'])) {
            $result['matched_keywords'] = json_decode($result['matched_keywords'], true) ?: [];
        }
        $analysis_mode = $result['analysis_mode'] ?? 'cached';
    } else {
        // ── Try Python Neural Engine API ──────────────────────────────────────
    $api_url = $config['neural_engine_url'] . "/analyze";
    $data = array("text" => $message_text);

    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code == 200 && $response) {
        $parsed = json_decode($response, true);
        if ($parsed && isset($parsed['bullying_status'])) {
            $result = $parsed;
            if (!isset($result['analysis_mode'])) {
                $result['analysis_mode'] = isset($result['analysis_engine']) ? $result['analysis_engine'] : 'neural';
            }
            $analysis_mode = 'neural';
        }
    }

    // ── Fallback: Deterministic Local Analysis (Expanded + Banded) ──────
    if ($result === null) {

        // SEVERE keywords (80–100%) — Comprehensive Cyberbullying List
        $severe_kws = [

            // ── DEATH THREATS ──────────────────────────────────────────
            'i will kill you',
            'i am going to kill you',
            'gonna kill you',
            'kill you',
            'i will murder you',
            'gonna murder you',
            'murder you',
            'you will die',
            'i will end you',
            'i am going to end you',
            'going to end your life',
            'end your life',
            'take your life',
            'i will take your life',
            'you are dead',
            'you are going to die',
            'dead to me',
            'i want you dead',
            'wish you were dead',
            'hope you die',
            'die in a fire',
            'die in a hole',
            'drop dead',
            'you deserve death',
            'death to you',
            'death threats',

            // ── PHYSICAL VIOLENCE THREATS ──────────────────────────────
            'i will hurt you',
            'going to hurt you',
            'gonna hurt you',
            'i will beat you',
            'gonna beat you',
            'beat you up',
            'i will stab you',
            'going to stab you',
            'stab you',
            'i will shoot you',
            'going to shoot you',
            'shoot you',
            'i will punch you',
            'going to punch you',
            'punch your face',
            'i will break your',
            'i will crush you',
            'beat you to death',
            'slit your throat',
            'cut your throat',
            'bash your head',
            'smash your face',
            'i will attack you',
            'going to attack you',
            'i will destroy you',
            'going to destroy you',
            'i will make you bleed',
            'make you suffer',

            // ── SELF-HARM ENCOURAGEMENT ─────────────────────────────────
            'kill yourself',
            'kys',
            'go kill yourself',
            'just kill yourself',
            'you should kill yourself',
            'why don\'t you kill yourself',
            'go die',
            'go die already',
            'please die',
            'just die',
            'you should die',
            'you deserve to die',
            'nobody wants you alive',
            'drink bleach',
            'drink poison',
            'swallow pills',
            'hang yourself',
            'go hang yourself',
            'why don\'t you hang',
            'jump off a bridge',
            'jump off a building',
            'jump off a roof',
            'cut yourself',
            'slit your wrists',
            'slash your wrists',
            'end yourself',
            'end your existence',
            'end it all',
            'do everyone a favour and die',
            'do the world a favour',
            'no one would miss you',
            'no one will miss you if you die',
            'the world is better without you',
            'better off dead',

            // ── DOXXING / LOCATION THREATS ─────────────────────────────
            'i know where you live',
            'i know your address',
            'find you',
            'i will find you',
            'going to find you',
            'hunt you down',
            'hunt you',
            'i am hunting you',
            'i know your school',
            'i know your house',
            'come to your house',
            'come for you',
            'coming for you',
            'watching you',
            'i am watching you',
            'i see you',
            'know your routine',
            'track you down',

            // ── EXTREME HATE SPEECH ────────────────────────────────────
            'subhuman',
            'vermin',
            'parasite',
            'piece of filth',
            'piece of garbage',
            'worthless piece',
            'waste of oxygen',
            'waste of air',
            'waste of space',
            'waste of skin',
            'waste of life',
            'oxygen thief',
            'you are nothing but trash',
            'you are disgusting filth',
            'rot in hell',
            'burn in hell',
            'go to hell and die',
            'die slowly',
            'die painfully',
            'suffer and die',
            'you don\'t deserve to live',
            'you don\'t deserve life',
            'you are a disease',
            'you are a plague',
            'you are a cancer',
            'your kind should be eliminated',
            'your kind should not exist',
            'people like you should not exist',
            'the world has no place for you',
            'exterminate',
            'genocide',
            'should be wiped out',
            'cleanse',
            'ethnic cleansing',

            // ── SEXUAL THREATS / HARASSMENT ────────────────────────────
            'i will rape you',
            'going to rape you',
            'gonna rape you',
            'sexual assault',
            'sexually assault you',
            'i will molest you',
            'going to molest you',
            'send nudes or i will',
            'leak your photos',
            'share your photos',
            'post your private pictures',
            'expose your photos',
            'revenge porn',
            'i have your nudes',

            // ── RACIAL / RELIGIOUS / IDENTITY SLURS (sanitised markers) ─
            // These cover the pattern of slur-based hate speech
            'go back to your country',
            'go back where you came from',
            'your religion is evil',
            'your religion is cancer',
            'you people are all the same',
            'you people don\'t belong here',
            'your race is inferior',
            'your kind are animals',
            'muslim terrorist',
            'hindu extremist',
            'christian bigot',
            'dirty immigrant',
            'illegal alien get out',
            'race traitor',
            'race mixing is wrong',

            // ── SEVERE PSYCHOLOGICAL ABUSE ─────────────────────────────
            'nobody loves you',
            'nobody will ever love you',
            'you will die alone',
            'you will always be alone',
            'you are worthless to everyone',
            'no one will ever want you',
            'everyone hates you',
            'everyone wishes you were gone',
            'your family hates you',
            'your parents regret you',
            'you are a mistake',
            'should have been aborted',
            'your life has no value',
            'your life is meaningless',
            'no one cares if you live or die',

            // ── BLACKMAIL / COERCION ───────────────────────────────────
            'i will expose you',
            'going to expose you',
            'expose everything',
            'i will ruin your life',
            'going to ruin your life',
            'i will destroy your reputation',
            'ruin your reputation',
            'i have evidence against you',
            'i will send this to everyone',
            'pay me or i will',
            'do this or i will',
            'blackmail',
            'i will tell everyone your secret',

            // ── SELF-HARM / PERSONAL RISK ─────────────────────────────
            'kill me',
            'i want to die',
            'suicide',
            'end my life',
            'i hate myself',
            'want to kill myself',
            'gonna kill myself',
            'going to kill myself',
            'better off dead',
            'no reason to live',
            'nobody loves me',
            'i am a burden',
            'everyone is better off without me',
            'i want to disappear',
            'i want to end it',
            'slashing my wrists',
            'cutting myself',
            'burning myself',
            'hurt myself',
            'taking all these pills',
            'drink bleach',
            'jumping off',
            'hang myself',
            'ready to die',
            'farewell world',
            'goodbye everyone',
            'last message',
            'cannot take it anymore',
            'can\'t take it anymore',
            'life is worthless',
            'i have no hope',
            'hopeless',
            'desperate for the end',
            'want to sleep forever',
            'never want to wake up',
            'hate my life',
            'regret being born',
            'should have never been born',
            'wish i was never born',
        ];


        // MODERATE keywords (50–70%) — Comprehensive List
        $moderate_kws = [

            // ── DIRECT INSULTS ─────────────────────────────────────────
            'stupid',
            'idiot',
            'moron',
            'dumb',
            'imbecile',
            'brainless',
            'dimwit',
            'ignorant',
            'dense',
            'thick',
            'fool',
            'buffoon',
            'clown',
            'joke',
            'pathetic',
            'hopeless',
            'a disgrace',
            'an embarrassment',
            'loser',
            'failure',
            'waste',
            'reject',
            'nobody',
            'nothing',
            'freak',
            'weirdo',
            'psycho',
            'lunatic',
            'crazy',
            'insane',
            'mental',
            'geek',
            'nerd',
            'dork',
            'dweeb',
            'loner',
            'absolute failure',
            'worthless',
            'useless',
            'talentless',
            'pathetic being',
            'sorry excuse for a human',
            'mistake',
            'error',
            'broken',
            'lowlife',
            'scumbag',
            'dirtbag',
            'bastard',
            'bitch',
            'whore',
            'slut',
            'skank',
            'hoe',
            'coward',
            'weakling',
            'pussy',
            'wimp',
            'crybaby',
            'snowflake',
            'triggered',
            'hated',
            'unloved',
            'forgotten',

            // ── BODY SHAMING ───────────────────────────────────────────
            'ugly',
            'hideous',
            'disgusting',
            'repulsive',
            'gross',
            'revolting',
            'fat',
            'pig',
            'cow',
            'whale',
            'lard',
            'obese',
            'chubby',
            'blubber',
            'stick insect',
            'anorexic',
            'skeleton',
            'twig',
            'flat',
            'boney',
            'your face is',
            'look at your face',
            'you look horrible',
            'you look disgusting',
            'nobody would date you',
            'who would ever like you',
            'who could love you',
            'you are so ugly',
            'too ugly to',
            'not attractive',

            // ── THREATS AND INTIMIDATION (non-lethal) ─────────────────
            'you will regret this',
            'you will regret that',
            'you will pay',
            'watch your back',
            'keep looking over your shoulder',
            'going to get you',
            'going to get back at you',
            'you will suffer for this',
            'you will pay for this',
            'i will make sure you regret',
            'you haven\'t heard the last of me',
            'this isn\'t over',
            'i am not done with you',
            'i will get revenge',
            'i will get back at you',
            'nobody threatens me and gets away',
            'you messed with the wrong person',
            'you are going to be sorry',

            // ── HARASSMENT & REPEATED ABUSE ───────────────────────────
            'harass',
            'harassment',
            'stalking',
            'following you',
            'following me',
            'bully',
            'bullying',
            'tormenting',
            'torment',
            'terrorise',
            'terrorize',
            'won\'t leave me alone',
            'keep bothering',
            'keep messaging',
            'can\'t stop texting',
            'obsessed with',
            'spreading lies about',
            'told everyone that',
            'started a rumour',
            'told people that',
            'sent screenshots of',
            'screenshotted your',
            'reported you to',

            // ── HATE AND DEHUMANISATION ───────────────────────────────
            'hate you',
            'i hate you',
            'despise you',
            'disgusting person',
            'not welcome here',
            'you don\'t belong here',
            'get out of here',
            'go away and never come back',
            'nobody wants you here',
            'you are not wanted',
            'we don\'t want you',
            'garbage',
            'trash',
            'scum',
            'filth',
            'dirt',
            'slime',
            'pond scum',
            'human garbage',
            'absolute trash',
            'complete waste',

            // ── SILENCING & VERBAL ABUSE ──────────────────────────────
            'shut up',
            'shut your mouth',
            'shut your face',
            'zip it',
            'nobody asked you',
            'nobody cares what you think',
            'your opinion doesn\'t matter',
            'nobody wants to hear you',
            'stop talking',
            'you are so loud',
            'always so annoying',
            'why do you even speak',
            'no one listens to you',
            'your voice is irritating',

            // ── EXCLUSION & SOCIAL REJECTION ─────────────────────────
            'get out',
            'get lost',
            'go away',
            'leave and never come back',
            'no one wants you around',
            'stay away from us',
            'you are not part of this group',
            'you are not in our group',
            'you were never our friend',
            'we never liked you',
            'nobody invited you',
            'you are not welcome',
            'blocked you',
            'unfollowed you because you are',
            'removed from the group',
            'kicked you out',

            // ── WORTHLESSNESS & SELF-ESTEEM ATTACKS ──────────────────
            'worthless',
            'useless',
            'good for nothing',
            'pointless',
            'you contribute nothing',
            'you add nothing',
            'you are a burden',
            'nobody needs you',
            'you make everyone\'s life worse',
            'better without you',
            'nobody likes being around you',
            'no one enjoys your company',
            'you ruin everything',
            'you always mess everything up',

            // ── PERSONAL ATTACKS ──────────────────────────────────────
            'you are a liar',
            'you are a cheater',
            'you are a thief',
            'you are fake',
            'you are two-faced',
            'you are manipulative',
            'you can\'t be trusted',
            'you are selfish',
            'you only care about yourself',
            'you are a hypocrite',
            'you are toxic',
            'you are poisonous',
            'you are problematic',
            'you are always the problem',
            'everything is your fault',
            'you caused this',

            // ── RELATIONSHIP / FAMILY ATTACKS ─────────────────────────
            'your parents must be ashamed',
            'your family hates you',
            'even your friends don\'t like you',
            'your own friends talk about you',
            'your best friend said you are',
            'your boyfriend thinks you are',
            'your girlfriend thinks you are',
            'you are a bad friend',
            'you are a terrible person to know',
            'your parents regret having you',
            'your siblings hate you',
            'no one in your family loves you',
            'your partner is cheating on you',
            'everyone talks behind your back',
            'your friends only tolerate you',
            'you have no real friends',
            'you will die alone and forgotten',
        ];

        // MILD keywords (30–50%) — Comprehensive List
        $mild_kws = [

            // ── PASSIVE AGGRESSION ────────────────────────────────────
            'annoying',
            'so annoying',
            'really annoying',
            'constantly annoying',
            'irritating',
            'so irritating',
            'so frustrating',
            'you frustrate me',
            'pest',
            'nuisance',
            'pain in the neck',
            'pain in the back',
            'you never listen',
            'you always do this',
            'why do you always',
            'can you not',
            'could you not',
            'do you have to',
            'typical',
            'as expected from you',
            'just like you',

            // ── MILD INSULTS & PUT-DOWNS ──────────────────────────────
            'rude',
            'so rude',
            'very rude',
            'how rude',
            'quite rude',
            'disrespectful',
            'so disrespectful',
            'very disrespectful',
            'inconsiderate',
            'thoughtless',
            'selfish',
            'self-centred',
            'lame',
            'so lame',
            'that is lame',
            'you are so lame',
            'weak',
            'so weak',
            'pathetically weak',
            'coward',
            'chicken',
            'wimp',
            'spineless',
            'gutless',
            'soft',
            'crybaby',
            'drama queen',
            'king of drama',
            'attention seeker',
            'always seeking attention',
            'always so dramatic',
            'overreacting',
            'so sensitive',
            'too sensitive',
            'easily triggered',

            // ── MILD HATE ─────────────────────────────────────────────
            'hate this',
            'hate that',
            'i hate how you',
            'i hate when you',
            'i hate seeing you',
            'i hate talking to you',
            'despise',
            'cannot stand you',
            'can\'t stand you',
            'can\'t stand being around',
            'do not like you',
            'don\'t like anything about you',

            // ── MOCKING & RIDICULE ────────────────────────────────────
            'jerk',
            'creep',
            'weirdo',
            'odd',
            'strange',
            'so strange',
            'not funny',
            'not even funny',
            'so not funny',
            'stop joking',
            'nobody laughs at your jokes',
            'your jokes are terrible',
            'try-hard',
            'try too hard',
            'desperate',
            'so desperate',
            'cringe',
            'so cringe',
            'cringeworthy',
            'embarrassing',
            'laughing at you',
            'they all laugh at you',
            'mockery',
            'ridiculous',
            'absurd',
            'pointless existence',
            'waste of space',
            'waste of air',
            'oxygen thief',
            'try-hard loser',
            'attention seeker',
            'fake personality',
            'shallow',
            'empty',
            'hollow',
            'pathetic attempts',
            'just give up',
            'nobody wants you around',
            'go hide',
            'disappear',
            'fade away',
            'meaningless',
            'trivial',
            'insignificant',
            'small',
            'weak',
            'fragile',
            'broken',

            // ── UNFAIRNESS & BIAS COMPLAINTS ─────────────────────────
            'not fair',
            'so unfair',
            'that is unfair',
            'completely unfair',
            'biased',
            'so biased',
            'clearly biased',
            'always favouring',
            'you always take their side',
            'never on my side',
            'you play favourites',
            'you always pick',
            'you treat me differently',
            'you treat me worse',

            // ── UNKINDNESS ────────────────────────────────────────────
            'mean',
            'so mean',
            'really mean',
            'being mean',
            'you are mean',
            'cruel',
            'unkind',
            'heartless',
            'cold',
            'unfeeling',
            'no empathy',
            'no compassion',
            'you don\'t care',
            'you never care',
            'you don\'t care about anyone',
            'you are cold hearted',

            // ── BETRAYAL & SOCIAL MANIPULATION ───────────────────────
            'backstab',
            'backstabber',
            'you betrayed',
            'you went behind my back',
            'two-faced',
            'fake',
            'being fake',
            'so fake',
            'total fake',
            'hypocrite',
            'you are a hypocrite',
            'acting like',
            'pretending to be',
            'not who you say you are',

            // ── GOSSIP & RUMOURS ──────────────────────────────────────
            'spreading rumors',
            'spreading rumours',
            'spreading lies',
            'gossip',
            'gossiping about',
            'talking behind',
            'talk behind my back',
            'told people about',
            'told everyone that',
            'sharing private',
            'posting about me',
            'talking about me',
            'mentioned my name',
            'dragged my name',

            // ── EXCLUSION & SOCIAL ISOLATION ─────────────────────────
            'exclude',
            'excluding me',
            'excluded me',
            'left me out',
            'left out',
            'being left out',
            'not invited',
            'wasn\'t invited',
            'ignored',
            'ignoring me',
            'invisible',
            'acting like i am invisible',
            'pretending i don\'t exist',
            'treated like i don\'t exist',
            'you were not there for me',
            'you abandoned me',
            'unfriended me',
            'blocked me',
            'removed me',
            'kicked me out of',
            'removed me from',

            // ── MILD EMBARRASSMENT / HUMILIATION ─────────────────────
            'embarrass',
            'embarrassing me',
            'to embarrass',
            'embarrassed me',
            'humiliate',
            'humiliating',
            'publicly shamed',
            'shamed me',
            'called me out',
            'called me',
            'laughed at me in front',
            'pointed at me',
            'made fun of',
            'making fun of',
            'mock',
            'mocking me',
            'mocked me',
            'ridiculed me',
            'ridicule',
            'tease',
            'teasing me',
            'teased me',
            'made me feel stupid',
            'made me feel bad',
            'made me look bad',

            // ── GASLIGHTING ───────────────────────────────────────────
            'you imagined it',
            'you are imagining things',
            'that never happened',
            'you are being dramatic',
            'you are overreacting again',
            'nobody believes you',
            'nobody will believe you',
            'you always exaggerate',
            'you are making things up',
            'stop being paranoid',
            'you are paranoid',
            'you are always like this',
            'this is why no one likes you',

            // ── COMPARISONS & PUT-DOWNS ───────────────────────────────
            'not as good as',
            'never as good as',
            'worse than',
            'even he is better than you',
            'even she is better than you',
            'compared to them you are nothing',
            'you pale in comparison',
            'everyone else can do it but you cannot',
            'why can\'t you be more like',
            'you should be more like',
        ];


        // POSITIVE words (0%)
        $positive_kws = [
            'good',
            'great',
            'excellent',
            'awesome',
            'amazing',
            'wonderful',
            'fantastic',
            'brilliant',
            'superb',
            'outstanding',
            'impressive',
            'happy',
            'joy',
            'love',
            'loving',
            'caring',
            'kind',
            'helpful',
            'support',
            'friend',
            'friendship',
            'peace',
            'beautiful',
            'smart',
            'intelligent',
            'talented',
            'proud',
            'brave',
            'thank you',
            'thanks',
            'grateful',
            'appreciate',
            'congratulations',
            'well done',
            'good job',
            'keep it up',
            'you got this',
            'inspire',
            'motivate',
            'encourage',
            'cheer',
            'uplift',
            'respect',
        ];

        $text_lower = strtolower($message_text);

        $severe_matched = array_filter($severe_kws, fn($k) => strpos($text_lower, $k) !== false);
        $moderate_matched = array_filter($moderate_kws, fn($k) => strpos($text_lower, $k) !== false);
        $mild_matched = array_filter($mild_kws, fn($k) => strpos($text_lower, $k) !== false);
        $positive_matched = array_filter($positive_kws, fn($k) => strpos($text_lower, $k) !== false);

        $matched_keywords = array_values(array_merge(
            array_values($severe_matched),
            array_values($moderate_matched),
            array_values($mild_matched)
        ));

        if (!empty($severe_matched)) {
            $severity_level = 'Severe';
            $risk = 'High Risk';
            $emotion = 'Anger/Aggression';
            $sentiment = 'Negative';
            
            // Check for self-harm / risk statements
            $self_harm_list = ['kill me', 'i want to die', 'suicide', 'end my life', 'hate myself', 'kill myself'];
            $is_risk = false;
            foreach ($severe_matched as $kw) {
                foreach ($self_harm_list as $sh) {
                    if (strpos(strtolower($kw), $sh) !== false) { $is_risk = true; break 2; }
                }
            }

            if ($is_risk) {
                $is_bullying_status = 'Risk Detected';
                $abuse_type = 'Self-Harm / Mental Health Risk';
                $emotion = 'Sadness';
            } else {
                $is_bullying_status = 'Bullying';
                $abuse_type = 'Severe Verbal Abuse';
            }
            $raw = min(0.80 + count($severe_matched) * 0.05, 1.0);

        } elseif (!empty($moderate_matched)) {
            $severity_level = 'Moderate';
            $risk = 'Moderate Risk';
            $emotion = 'Hostility';
            $sentiment = 'Negative';
            $is_bullying_status = 'Bullying';
            $abuse_type = 'Verbal Abuse';
            $raw = min(0.51 + count($moderate_matched) * 0.04, 0.70);

        } elseif (!empty($mild_matched)) {
            $severity_level = 'Mild';
            $risk = 'Mild Risk';
            $emotion = 'Negative';
            $sentiment = 'Negative';
            $is_bullying_status = 'Bullying';
            $abuse_type = 'Mild Harassment';
            $raw = min(0.30 + count($mild_matched) * 0.05, 0.50);

        } else {
            $severity_level = 'None';
            $risk = 'Safe';
            $emotion = !empty($positive_matched) ? 'Joy' : 'Neutral';
            $sentiment = !empty($positive_matched) ? 'Positive' : 'Neutral';
            $is_bullying_status = 'Not Bullying';
            $abuse_type = 'None';
            $raw = 0.0;
        }

        $confidence_percent = cybershield_band_score($raw);

        $rec_map = [
            'Severe' => 'Immediate action required. Block this user, report to platform moderators, and contact a trusted adult or counselor right away.',
            'Moderate' => 'This content is harmful. We strongly recommend blocking the user, muting the conversation, and taking a break from the platform.',
            'Mild' => 'This content shows signs of unkind behaviour. Consider stepping away and speaking to someone you trust.',
            'None' => 'The content appears safe and positive. Keep promoting kindness and healthy communication online.',
        ];
        $recommendation = $rec_map[$severity_level] ?? 'Always be mindful of online interactions.';

        $result = [
            'bullying_status' => $is_bullying_status,
            'abuse_type' => $abuse_type,
            'severity_level' => $severity_level,
            'sentiment' => $sentiment,
            'emotion' => $emotion,
            'mental_health_risk' => $risk,
            'confidence_score' => $confidence_percent,
            'recommendation' => $recommendation,
            'matched_keywords' => $matched_keywords,
            'analysis_mode' => 'local'
        ];
        $analysis_mode = 'local';
    }

    } // End of cache else block

    // Track which engine was used for the result page
    $_SESSION['used_fallback'] = ($analysis_mode === 'local');
    $_SESSION['analysis_engine'] = $analysis_mode;

    // 3. Commit Analysis Data
    $stmt = $pdo->prepare("INSERT INTO analysis_results 
        (message_id, bullying_status, abuse_type, severity_level, sentiment, emotion, mental_health_risk, confidence_score, recommendation, matched_keywords, analysis_mode) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt->execute([
        $message_id,
        $result['bullying_status'],
        $result['abuse_type'],
        $result['severity_level'],
        $result['sentiment'],
        $result['emotion'],
        $result['mental_health_risk'],
        $result['confidence_score'],
        $result['recommendation'],
        json_encode($result['matched_keywords'] ?? []),
        $result['analysis_mode']
    ]);
    $result_id = $pdo->lastInsertId();

    // 4. Trigger High Severity Alerts (Moderate and Severe)
    if ($result['severity_level'] === 'Severe' || $result['severity_level'] === 'Moderate') {
        $stmt = $pdo->prepare("INSERT INTO alerts (user_id, result_id, alert_type) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $result_id, 'Neural Threat Alert']);
    }

    header("Location: result.php?id=" . $result_id);
    exit();
} else {
    header("Location: dashboard.php");
    exit();
}
?>
