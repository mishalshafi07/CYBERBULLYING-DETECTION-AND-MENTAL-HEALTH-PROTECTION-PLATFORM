<?php
// Auto-copy images if they don't exist in assets/img/
$imgDir = __DIR__ . '/assets/img';
if (!is_dir($imgDir)) {
    mkdir($imgDir, 0777, true);
}

// Paths to the uploaded images
$sourceBinfas = 'C:/Users/LENOVO/.gemini/antigravity/brain/1738e568-ade2-4881-b6d1-027b5f18d370/media__1777704254956.jpg';
$sourceMishal = 'C:/Users/LENOVO/.gemini/antigravity/brain/1738e568-ade2-4881-b6d1-027b5f18d370/media__1777704362224.jpg';

if (file_exists($sourceBinfas) && !file_exists($imgDir . '/binfas.jpg')) {
    copy($sourceBinfas, $imgDir . '/binfas.jpg');
}
if (file_exists($sourceMishal) && !file_exists($imgDir . '/mishal.jpg')) {
    copy($sourceMishal, $imgDir . '/mishal.jpg');
}

$details = [
    'binfas' => [
        'name' => 'MOHAMMED BINFAS',
        'title' => 'Neural Architect / Core Developer',
        'image' => 'assets/img/binfas.jpg',
        'description' => 'Mohammed Binfas is one of the administrators and core developers of the Neural Defense project, responsible for managing system operations, interface design, and secure communication modules. He contributed to the development of the futuristic dashboard, real-time monitoring features, and AI-integrated user interactions. His area of focus includes frontend development, cybersecurity concepts, and creating an advanced digital defense environment for the platform.',
        'color' => 'var(--neon-blue)'
    ],
    'mishal' => [
        'name' => 'MOHAMMED MISHAL',
        'title' => 'Backend Operations / Security Protocols',
        'image' => 'assets/img/mishal.jpg',
        'description' => 'Mohammed Mishal is one of the administrators and core developers of the Neural Defense project, responsible for handling backend systems, database management, and security protocols. He contributed to the implementation of core functionalities, system integration, and AI-based communication features within the platform. His area of focus includes backend development, system security, and optimizing the performance and reliability of the digital defense network.',
        'color' => 'var(--neon-pink)'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Neural Architects | CyberShield</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body style="display: flex; flex-direction: column; min-height: 100vh;">
    <header class="cyber-header">
        <div class="logo-cyber">CYBER<span>SHIELD</span></div>
        <a href="index.php" class="btn-neon" style="padding: 0.5rem 1.5rem; font-size: 0.8rem;">[ RETURN_BASE ]</a>
    </header>

    <div style="flex: 1; display: flex; flex-direction: column; align-items: center; padding: 4rem 5%;">
        
        <div style="text-align: center; margin-bottom: 4rem;">
            <div class="mono" style="font-size: 0.9rem; letter-spacing: 6px; color: #888; margin-bottom: 1rem;">[ PROJECT_LEADERS ]</div>
            <h1 style="font-family: 'Orbitron'; font-size: 3rem; color: #fff; text-shadow: 0 0 20px rgba(255,255,255,0.2);">NEURAL <span>ARCHITECTS</span></h1>
        </div>

        <div style="display: flex; flex-direction: column; gap: 3rem; width: 100%; max-width: 900px;">
            <?php foreach ($details as $key => $admin): ?>
            <div id="<?php echo $key; ?>" class="cyber-panel" style="display: flex; gap: 2.5rem; border-color: <?php echo $admin['color']; ?>; padding: 2.5rem; align-items: flex-start; flex-wrap: wrap; scroll-margin-top: 2rem;">
                
                <!-- Smaller Image Container -->
                <div style="flex-shrink: 0; width: 180px; margin: 0 auto;">
                    <div style="border: 2px solid <?php echo $admin['color']; ?>; border-radius: 8px; overflow: hidden; box-shadow: 0 0 15px <?php echo $admin['color']; ?>44;">
                        <img src="<?php echo htmlspecialchars($admin['image']); ?>" alt="<?php echo htmlspecialchars($admin['name']); ?>" style="width: 100%; height: auto; display: block; object-fit: cover;">
                    </div>
                </div>

                <!-- Text Details -->
                <div style="flex: 1; min-width: 300px;">
                    <div class="mono" style="font-size: 0.75rem; letter-spacing: 5px; color: <?php echo $admin['color']; ?>; margin-bottom: 0.5rem;">[ CORE_PERSONNEL ]</div>
                    <h2 style="font-family: 'Orbitron'; font-size: 2.2rem; color: #fff; margin-bottom: 0.5rem;"><?php echo htmlspecialchars($admin['name']); ?></h2>
                    <div style="font-family: 'Share Tech Mono'; color: #888; font-size: 1rem; margin-bottom: 1.5rem; border-bottom: 1px dashed #444; padding-bottom: 1rem;">
                        &gt; <?php echo htmlspecialchars($admin['title']); ?>
                    </div>

                    <p style="color: #ccc; line-height: 1.8; font-family: 'Share Tech Mono'; font-size: 1.05rem; text-align: justify;">
                        <?php echo htmlspecialchars($admin['description']); ?>
                    </p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="cyber-readout">
        <div>PERSONNEL DATA CLASSIFIED</div>
        <div>AUTHORIZED ACCESS ONLY</div>
    </div>
</body>
</html>
