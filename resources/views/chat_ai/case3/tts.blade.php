<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Test TTS</title>
</head>
<body>

  <p id="text">Văn bản: Hello how are you</p>
  <button onclick="speakText()">Speak</button>

  <script>
    function speakText() {
      const text = document.getElementById('text')?.innerText || "Hello";
      const utterance = new SpeechSynthesisUtterance(text.replace("Văn bản:", "").trim());
      utterance.lang = 'en-US'; // Bạn có thể thử vi-VN nếu máy có hỗ trợ

      console.log("Đang đọc:", utterance.text);

      speechSynthesis.speak(utterance);
    }
  </script>

</body>
</html>
