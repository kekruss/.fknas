<?php
session_start();

class CaptchaGenerator {
    private $width = 300;
    private $height = 80;
    private $length = 5;
    private $font_size = 24;
    private $font_file = 'arial.ttf';
    private $noise_image = 'noise.jpg';
    
    public function __construct() {
        if (!file_exists($this->noise_image)) {
            $this->createNoiseImage();
        }
    }
    
    private function createNoiseImage() {
        $image = imagecreate($this->width, $this->height);
        $background = imagecolorallocate($image, 255, 255, 255);
        
        for ($i = 0; $i < 1000; $i++) {
            $color = imagecolorallocate($image, rand(150, 255), rand(150, 255), rand(150, 255));
            imagesetpixel($image, rand(0, $this->width), rand(0, $this->height), $color);
        }
        
        imagejpeg($image, $this->noise_image, 90);
        imagedestroy($image);
    }
    
    public function generateCode() {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';
        for ($i = 0; $i < $this->length; $i++) {
            $code .= $chars[rand(0, strlen($chars) - 1)];
        }
        $_SESSION['captcha_code'] = $code;
        return $code;
    }
    
    public function createImage() {
        if (!file_exists($this->noise_image)) {
            die('Noise image not found');
        }
        
        $image = imagecreatefromjpeg($this->noise_image);
        $code = $this->generateCode();
        
        $text_color = imagecolorallocate($image, 0, 0, 0);
        $x = 20;
        
        for ($i = 0; $i < strlen($code); $i++) {
            $angle = rand(-10, 10);
            $y = rand(40, 60);
            imagettftext($image, $this->font_size, $angle, $x, $y, $text_color, $this->font_file, $code[$i]);
            $x += 40;
        }
        
        header('Content-Type: image/jpeg');
        imagejpeg($image);
        imagedestroy($image);
    }
    
    public function validate($input) {
        if (!isset($_SESSION['captcha_code'])) {
            return false;
        }
        
        $result = strtoupper(trim($input)) === $_SESSION['captcha_code'];
        unset($_SESSION['captcha_code']);
        return $result;
    }
}

$captcha = new CaptchaGenerator();

if (isset($_GET['image'])) {
    $captcha->createImage();
    exit;
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_input = $_POST['captcha_input'] ?? '';
    if ($captcha->validate($user_input)) {
        $message = '<div style="color: green; font-weight: bold;">✓ CAPTCHA пройдена успешно!</div>';
    } else {
        $message = '<div style="color: red; font-weight: bold;">✗ Неверный код CAPTCHA. Попробуйте снова.</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CAPTCHA Проверка</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .captcha-image {
            border: 2px solid #ddd;
            padding: 10px;
            margin: 20px 0;
            background: #f9f9f9;
        }
        input[type="text"] {
            padding: 10px;
            font-size: 16px;
            width: 200px;
            margin-right: 10px;
        }
        button {
            padding: 10px 20px;
            font-size: 16px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        button:hover {
            background: #0056b3;
        }
        .refresh {
            background: #28a745;
            margin-left: 10px;
        }
        .refresh:hover {
            background: #1e7e34;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Проверка CAPTCHA</h1>
        
        <?php echo $message; ?>
        
        <form method="POST" action="">
            <div class="captcha-image">
                <img src="?image=1&<?php echo time(); ?>" alt="CAPTCHA" id="captcha-img">
                <br>
                <button type="button" class="refresh" onclick="refreshCaptcha()">😈 Обновить</button>
            </div>
            
            <div>
                <input type="text" name="captcha_input" placeholder="Введите код с картинки" required>
                <button type="submit">Проверить</button>
            </div>
        </form>
        
        <div style="margin-top: 20px; font-size: 14px; color: #666;">
            <strong>Инструкция:</strong> Введите символы, которые видите на изображении выше.
        </div>
    </div>

    <script>
        function refreshCaptcha() {
            var img = document.getElementById('captcha-img');
            img.src = '?image=1&' + new Date().getTime();
        }
    </script>
</body>
</html>