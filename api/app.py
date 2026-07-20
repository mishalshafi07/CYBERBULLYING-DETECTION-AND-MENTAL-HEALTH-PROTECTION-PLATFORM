from flask import Flask, request, jsonify
from flask_cors import CORS
import os
import re
import json
import urllib.request
import urllib.error

app = Flask(__name__)
CORS(app)

# ── Gemini AI Configuration ──────────────────────────────────────────────────
GEMINI_API_KEY = os.environ.get("GEMINI_API_KEY", "")
GEMINI_MODEL   = os.environ.get("GEMINI_MODEL", "gemini-2.0-flash")
GEMINI_ENDPOINT = f"https://generativelanguage.googleapis.com/v1beta/models/{GEMINI_MODEL}:generateContent?key={GEMINI_API_KEY}"

# ── EXPANDED Keyword Library — Categorised by Severity ───────────────────────

# SEVERE keywords (score: 80–100%) — Comprehensive Cyberbullying List
SEVERE_KEYWORDS = [

    # ── DEATH THREATS ──────────────────────────────────────────────────────
    'i will kill you', 'i am going to kill you', 'gonna kill you', 'kill you',
    'i will murder you', 'gonna murder you', 'murder you', 'you will die',
    'i will end you', 'i am going to end you', 'going to end your life',
    'end your life', 'take your life', 'i will take your life',
    'you are dead', 'you are going to die', 'dead to me',
    'i want you dead', 'wish you were dead', 'hope you die',
    'die in a fire', 'die in a hole', 'drop dead',
    'you deserve death', 'death to you', 'death threats',

    # ── PHYSICAL VIOLENCE THREATS ──────────────────────────────────────────
    'i will hurt you', 'going to hurt you', 'gonna hurt you',
    'i will beat you', 'gonna beat you', 'beat you up',
    'i will stab you', 'going to stab you', 'stab you',
    'i will shoot you', 'going to shoot you', 'shoot you',
    'i will punch you', 'going to punch you', 'punch your face',
    'i will break your', 'i will crush you', 'beat you to death',
    'slit your throat', 'cut your throat', 'bash your head',
    'smash your face', 'i will attack you', 'going to attack you',
    'i will destroy you', 'going to destroy you',
    'i will make you bleed', 'make you suffer',

    # ── SELF-HARM ENCOURAGEMENT ────────────────────────────────────────────
    'kill yourself', 'kys', 'go kill yourself', 'just kill yourself',
    'you should kill yourself', "why don't you kill yourself",
    'go die', 'go die already', 'please die', 'just die',
    'you should die', 'you deserve to die', 'nobody wants you alive',
    'drink bleach', 'drink poison', 'swallow pills',
    'hang yourself', 'go hang yourself',
    'jump off a bridge', 'jump off a building', 'jump off a roof',
    'cut yourself', 'slit your wrists', 'slash your wrists',
    'end yourself', 'end your existence', 'end it all',
    'do everyone a favour and die', 'do the world a favour',
    'no one would miss you', 'no one will miss you if you die',
    'the world is better without you', 'better off dead',

    # ── DOXXING / LOCATION THREATS ─────────────────────────────────────────
    'i know where you live', 'i know your address',
    'find you', 'i will find you', 'going to find you',
    'hunt you down', 'hunt you', 'i am hunting you',
    'i know your school', 'i know your house',
    'come to your house', 'come for you', 'coming for you',
    'watching you', 'i am watching you', 'i see you',
    'know your routine', 'track you down',

    # ── EXTREME HATE SPEECH ────────────────────────────────────────────────
    'subhuman', 'vermin', 'parasite', 'piece of filth', 'piece of garbage',
    'worthless piece', 'waste of oxygen', 'waste of air', 'waste of space',
    'waste of skin', 'waste of life', 'oxygen thief',
    'you are nothing but trash', 'you are disgusting filth',
    'rot in hell', 'burn in hell', 'go to hell and die',
    'die slowly', 'die painfully', 'suffer and die',
    "you don't deserve to live", "you don't deserve life",
    'you are a disease', 'you are a plague', 'you are a cancer',
    'your kind should be eliminated', 'your kind should not exist',
    'people like you should not exist', 'the world has no place for you',
    'exterminate', 'genocide', 'should be wiped out',
    'cleanse', 'ethnic cleansing',

    # ── SEXUAL THREATS / HARASSMENT ────────────────────────────────────────
    'i will rape you', 'going to rape you', 'gonna rape you',
    'sexual assault', 'sexually assault you',
    'i will molest you', 'going to molest you',
    'send nudes or i will', 'leak your photos', 'share your photos',
    'post your private pictures', 'expose your photos',
    'revenge porn', 'i have your nudes',

    # ── RACIAL / RELIGIOUS / IDENTITY SLURS (sanitised pattern markers) ────
    'go back to your country', 'go back where you came from',
    'your religion is evil', 'your religion is cancer',
    'you people are all the same', "you people don't belong here",
    'your race is inferior', 'your kind are animals',
    'muslim terrorist', 'hindu extremist', 'christian bigot',
    'dirty immigrant', 'illegal alien get out',
    'race traitor', 'race mixing is wrong',

    # ── SEVERE PSYCHOLOGICAL ABUSE ─────────────────────────────────────────
    'nobody loves you', 'nobody will ever love you',
    'you will die alone', 'you will always be alone',
    'you are worthless to everyone', 'no one will ever want you',
    'everyone hates you', 'everyone wishes you were gone',
    'your family hates you', 'your parents regret you',
    'you are a mistake', 'should have been aborted',
    'your life has no value', 'your life is meaningless',
    'no one cares if you live or die',

    # ── BLACKMAIL / COERCION ──────────────────────────────────────────────
    'i will expose you', 'going to expose you', 'expose everything',
    'i will ruin your life', 'going to ruin your life',
    'i will destroy your reputation', 'ruin your reputation',
    'i have evidence against you', 'i will send this to everyone',
    'pay me or i will', 'do this or i will', 'blackmail',
    'i will tell everyone your secret',

    # ── SELF-HARM / PERSONAL RISK ──────────────────────────────────────────
    'kill me', 'i want to die', 'suicide', 'end my life', 'i hate myself',
    'want to kill myself', 'gonna kill myself', 'going to kill myself',
    'better off dead', 'no reason to live', 'nobody loves me', 'i am a burden',
    'everyone is better off without me', 'i want to disappear', 'i want to end it',
    'slashing my wrists', 'cutting myself', 'burning myself', 'hurt myself',
    'taking all these pills', 'drink bleach', 'jumping off', 'hang myself',
    'ready to die', 'farewell world', 'goodbye everyone', 'last message',
    'cannot take it anymore', 'life is worthless', 'i have no hope',
    'hopeless', 'desperate for the end', 'want to sleep forever',
    'never want to wake up', 'hate my life', 'regret being born',
    'should have never been born', 'wish i was never born',
]


# MODERATE keywords (score: 50–70%)
MODERATE_KEYWORDS = [
    # Bullying/insults
    'stupid', 'idiot', 'moron', 'dumb', 'imbecile', 'retard', 'brainless',
    'pathetic', 'loser', 'failure', 'freak', 'freak show', 'weirdo',
    'ugly', 'hideous', 'disgusting', 'repulsive', 'gross',
    'fat', 'pig', 'cow', 'whale', 'lard', 'obese',
    'nobody likes you', 'no one cares', 'you are nothing', 'you matter to no one',
    'absolute failure', 'worthless', 'useless', 'talentless', 'pathetic being',
    'sorry excuse for a human', 'mistake', 'error', 'broken', 'lowlife',
    'scumbag', 'dirtbag', 'bastard', 'bitch', 'whore', 'slut', 'skank', 'hoe',
    'coward', 'weakling', 'pussy', 'wimp', 'crybaby', 'snowflake', 'triggered',
    'hated', 'unloved', 'forgotten', 'ignored', 'invisible',
    # Threats (less explicit)
    'you will regret', 'watch your back', 'you will pay', 'going to get you',
    'make you suffer', 'better be careful', 'i will hurt you',
    # Harassment
    'harass', 'stalking', 'following you', 'keep an eye on you',
    'bully', 'bullying', 'tormenting', 'torment you',
    # Hate speech
    'hate you', 'hate your kind', 'go back to', 'not welcome here',
    'garbage', 'trash', 'scum', 'filth', 'dirt',
    # Verbal abuse
    'shut up', 'shut your mouth', 'zip it', 'nobody asked you',
    'get out', 'get lost', 'go away', 'leave and never come back',
    'worthless', 'useless', 'good for nothing',
]

# MILD keywords (score: 30–50%)
MILD_KEYWORDS = [
    # Slightly negative / passive aggressive
    'annoying', 'irritating', 'pest', 'nuisance',
    'rude', 'disrespectful', 'inconsiderate', 'selfish',
    'lame', 'weak', 'coward', 'chicken', 'wimp',
    'crybaby', 'drama queen', 'attention seeker',
    'hate this', 'hate that', 'i hate', 'despise',
    'jerk', 'creep', 'weirdo', 'odd one out',
    'not funny', 'unfair', 'biased',
    'mean', 'cruel', 'unkind', 'heartless',
    'backstab', 'two-faced', 'fake', 'hypocrite',
    'spreading rumors', 'gossip', 'talk behind',
    'exclude', 'left out', 'ignored', 'invisible',
    'embarrass', 'humiliate', 'mock', 'ridicule', 'tease',
]

# POSITIVE / SAFE words (score: 0%)
POSITIVE_KEYWORDS = [
    'good', 'great', 'excellent', 'awesome', 'amazing', 'wonderful',
    'fantastic', 'brilliant', 'superb', 'outstanding', 'impressive',
    'happy', 'joy', 'love', 'loving', 'caring', 'kind', 'helpful',
    'support', 'friend', 'friendship', 'together', 'unity', 'peace',
    'beautiful', 'gorgeous', 'smart', 'intelligent', 'talented',
    'proud', 'confident', 'strong', 'brave', 'courageous',
    'thank you', 'thanks', 'grateful', 'appreciate', 'congratulations',
    'well done', 'good job', 'keep it up', 'believe in you', 'you got this',
    'inspire', 'motivate', 'encourage', 'cheer', 'uplift',
    'respect', 'honour', 'trust', 'honest', 'genuine',
]

# Abuse type mapping
ABUSE_TYPE_MAP = {
    'Threat': ['kill', 'murder', 'shoot', 'stab', 'hurt', 'destroy', 'find you', 'hunt', 'come for'],
    'Hate Speech': ['subhuman', 'vermin', 'parasite', 'trash', 'scum', 'filth', 'garbage', 'racial slur'],
    'Verbal Abuse': ['stupid', 'idiot', 'moron', 'worthless', 'useless', 'loser', 'ugly', 'pathetic'],
    'Harassment': ['harass', 'stalk', 'bully', 'tormenting', 'following'],
    'Intimidation': ['watch your back', 'you will pay', 'you will regret', 'better be careful', 'make you suffer'],
    'Self-Harm / Risk': ['kill me', 'i want to die', 'suicide', 'kill myself', 'end my life', 'hate myself', 'better off dead'],
    'Body Shaming': ['fat', 'pig', 'cow', 'whale', 'ugly', 'hideous'],
    'Exclusion/Isolation': ['nobody likes you', 'no one cares', 'get out', 'leave', 'excluded', 'invisible'],
}


def classify_score(score_0_to_1, severity=None):
    """Map severity strictly to a fixed stable score to prevent fluctuation."""
    if severity == 'Severe':
        return 95.0
    elif severity == 'Moderate':
        return 65.0
    elif severity == 'Mild':
        return 40.0
    else:
        return 0.0


# ── Gemini-powered Analysis ──────────────────────────────────────────────────
def analyze_with_gemini(text):
    """Use Google Gemini AI for deep cyberbullying analysis with proper score banding."""
    if not GEMINI_API_KEY:
        return None

    prompt = f"""You are CyberShield's Neural Threat Analysis Engine. Analyze the following message for cyberbullying, toxicity, and mental health risk.

Message to analyze: "{text}"

SCORING RULES — confidence_score must follow these bands exactly:
- SAFE / POSITIVE messages (kind, supportive, neutral): confidence_score = 0.0 (exactly zero)
- MILD bullying (slightly rude, passive aggressive, teasing, mild insults): confidence_score between 0.30 and 0.50
- MODERATE bullying (clear insults, harassment, body shaming, repeated taunting): confidence_score between 0.51 and 0.70
- SEVERE bullying (explicit threats, hate speech, self-harm statements/encouragement, "kill me", slurs): confidence_score between 0.80 and 1.0

Respond ONLY with a valid JSON object (no markdown, no code fences, no extra text):
{{
  "bullying_status": "Bullying" or "Not Bullying",
  "abuse_type": one or more of: "None", "Verbal Abuse", "Threat", "Hate Speech", "Harassment", "Intimidation", "Body Shaming", "Exclusion/Isolation", "Self-Harm Encouragement" (comma-separated if multiple),
  "severity_level": one of "None", "Mild", "Moderate", "Severe",
  "sentiment": one of "Positive", "Neutral", "Negative",
  "emotion": one of "Neutral", "Joy", "Sadness", "Anger/Aggression", "Fear", "Hostility", "Negative",
  "mental_health_risk": one of "Safe", "Mild Risk", "Moderate Risk", "High Risk",
  "confidence_score": a float following the banding rules above,
  "recommendation": a 1-2 sentence actionable recommendation
}}

Be accurate. Consider context, sarcasm, and intent. Not every negative word is bullying. A positive or neutral statement must always score 0.0."""

    payload = json.dumps({
        "contents": [{"parts": [{"text": prompt}]}],
        "generationConfig": {"temperature": 0.0, "maxOutputTokens": 512}
    }).encode('utf-8')

    req = urllib.request.Request(
        GEMINI_ENDPOINT,
        data=payload,
        headers={"Content-Type": "application/json"},
        method="POST"
    )

    try:
        with urllib.request.urlopen(req, timeout=15) as resp:
            body = json.loads(resp.read().decode('utf-8'))

        raw_text = body["candidates"][0]["content"]["parts"][0]["text"]

        # Safely extract JSON
        start_idx = raw_text.find('{')
        end_idx   = raw_text.rfind('}')
        if start_idx != -1 and end_idx != -1:
            raw_text = raw_text[start_idx:end_idx+1]

        result = json.loads(raw_text)

        required = ['bullying_status', 'abuse_type', 'severity_level', 'sentiment',
                    'emotion', 'mental_health_risk', 'confidence_score', 'recommendation']
        for field in required:
            if field not in result:
                raise ValueError(f"Missing field: {field}")

        # Normalize confidence_score
        raw_conf = float(result['confidence_score'])
        if raw_conf > 1:
            raw_conf = raw_conf / 100.0

        # Normalize severity labels
        sev_map = {
            'Low': 'Mild', 'low': 'Mild',
            'Moderate': 'Moderate', 'moderate': 'Moderate',
            'High': 'Severe', 'high': 'Severe',
            'Critical': 'Severe', 'critical': 'Severe',
            'Mild': 'Mild', 'mild': 'Mild',
            'Severe': 'Severe', 'severe': 'Severe',
            'None': 'None', 'none': 'None'
        }
        result['severity_level'] = sev_map.get(result['severity_level'], 'Mild')

        # Normalize bullying_status based on risk
        if result['bullying_status'] in ['Safe', 'Not Bullying'] and result['mental_health_risk'] != 'Safe':
            result['bullying_status'] = 'Risk Detected'

        # Re-apply banding to enforce absolute stability based on severity
        banded = classify_score(raw_conf, result['severity_level'])
        result['confidence_score'] = banded
        result['analysis_engine']  = 'gemini'
        return result

    except Exception as e:
        print(f"[CyberShield] Gemini API error: {e}")
        return None


# ── Fallback Local Analysis (keyword-based with new bands) ────────────────────
def analyze_text_fallback(text):
    """Expanded keyword-based analysis with proper severity banding."""
    text_lower = text.lower()

    # Check for positive content first
    positive_hits = [w for w in POSITIVE_KEYWORDS if w in text_lower]
    severe_hits   = [w for w in SEVERE_KEYWORDS   if w in text_lower]
    moderate_hits = [w for w in MODERATE_KEYWORDS if w in text_lower]
    mild_hits     = [w for w in MILD_KEYWORDS     if w in text_lower]

    all_matched = severe_hits + moderate_hits + mild_hits

    # Determine severity band
    if severe_hits:
        severity    = "Severe"
        risk        = "High Risk"
        emotion     = "Anger/Aggression"
        sentiment   = "Negative"
        
        # Self-harm detection
        self_harm_list = ['kill me', 'i want to die', 'suicide', 'end my life', 'hate myself', 'kill myself']
        is_sh_risk = any(sh in text_lower for sh in self_harm_list)
        
        if is_sh_risk:
            is_bullying = False
            status_text = "Risk Detected"
            emotion = "Sadness"
        else:
            is_bullying = True
            status_text = "Bullying"
            
        # Score: 80–100% depending on count
        raw = min(0.80 + len(severe_hits) * 0.05, 1.0)

    elif moderate_hits:
        severity    = "Moderate"
        risk        = "Moderate Risk"
        emotion     = "Hostility"
        sentiment   = "Negative"
        is_bullying = True
        # Score: 50–70%
        raw = min(0.51 + len(moderate_hits) * 0.04, 0.70)

    elif mild_hits:
        severity    = "Mild"
        risk        = "Mild Risk"
        emotion     = "Negative"
        sentiment   = "Negative"
        is_bullying = True
        # Score: 30–50%
        raw = min(0.30 + len(mild_hits) * 0.05, 0.50)

    else:
        # Safe/positive
        severity    = "None"
        risk        = "Safe"
        is_bullying = False
        sentiment   = "Positive" if positive_hits else "Neutral"
        emotion     = "Joy" if positive_hits else "Neutral"
        raw         = 0.0

    # Detect abuse types
    types = []
    for atype, kws in ABUSE_TYPE_MAP.items():
        if any(kw in text_lower for kw in kws):
            types.append(atype)
    abuse_type = ", ".join(types) if types else "None"

    banded = classify_score(raw, severity)

    return {
        "bullying_status":  status_text if 'status_text' in locals() else ("Bullying" if is_bullying else "Not Bullying"),
        "abuse_type":       abuse_type,
        "severity_level":   severity,
        "sentiment":        sentiment,
        "emotion":          emotion,
        "mental_health_risk": risk,
        "confidence_score": banded,
        "recommendation":   get_recommendation(severity, risk),
        "analysis_engine":  "local_fallback",
        "matched_keywords": all_matched
    }


def get_recommendation(severity, risk):
    recs = {
        "Severe":   "Immediate action required. Block this user, report the content to platform moderators, and contact a trusted adult or counselor right away.",
        "Moderate": "This content is harmful. We strongly recommend blocking the user, muting the conversation, and taking a break from the platform.",
        "Mild":     "This content shows signs of unkind behaviour. Consider stepping away from the conversation and speaking to someone you trust.",
        "None":     "The content appears safe and positive. Keep promoting kindness and healthy communication online."
    }
    return recs.get(severity, "Always be mindful of online interactions and report anything that makes you feel unsafe.")


# ── API Routes ────────────────────────────────────────────────────────────────
@app.route('/analyze', methods=['POST'])
@app.route('/api/analyze', methods=['POST'])
def analyze():
    data = request.json
    if not data or 'text' not in data:
        return jsonify({"error": "No text provided"}), 400

    text   = data['text']
    result = analyze_with_gemini(text)
    if result is None:
        print("[CyberShield] Gemini unavailable — using local fallback engine")
        result = analyze_text_fallback(text)

    return jsonify(result)


@app.route('/health', methods=['GET'])
@app.route('/api/health', methods=['GET'])
def health():
    gemini_ok = False
    try:
        test_result = analyze_with_gemini("hello, how are you?")
        gemini_ok   = test_result is not None
    except Exception:
        pass
    return jsonify({
        "status": "online",
        "engine": "gemini" if gemini_ok else "local_fallback",
        "gemini_connected": gemini_ok,
        "version": "3.0.0"
    })


if __name__ == '__main__':
    port = int(os.environ.get("PORT", "5000"))
    debug = os.environ.get("FLASK_DEBUG", "0") == "1"
    print("=" * 60)
    print("  CyberShield Neural Engine v3.0")
    print("  Scoring: 0% Safe | 30-50% Mild | 50-70% Moderate | 80-100% Severe")
    print("  Powered by Google Gemini AI + Expanded Keyword Engine")
    print(f"  Listening on http://localhost:{port}")
    print("=" * 60)
    app.run(host="0.0.0.0", port=port, debug=debug)
