<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Word File Download</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 600px;
            padding: 40px;
            text-align: center;
        }

        h1 {
            color: #667eea;
            font-size: 2.5em;
            margin-bottom: 20px;
        }

        .icon {
            font-size: 5em;
            margin: 20px 0;
        }

        p {
            color: #666;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .info-box {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 15px;
            margin: 20px 0;
            text-align: left;
        }

        .info-box strong {
            color: #667eea;
        }

        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 40px;
            border: none;
            border-radius: 50px;
            font-size: 1.2em;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 20px 10px;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.4);
        }

        .btn-secondary:hover {
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.6);
        }

        .steps {
            text-align: left;
            margin: 30px 0;
        }

        .steps ol {
            padding-left: 20px;
        }

        .steps li {
            margin: 10px 0;
            color: #333;
        }

        .success {
            color: #28a745;
            font-weight: bold;
        }

        .error {
            color: #dc3545;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="icon">📄</div>
        <h1>Test Word File Download</h1>
        
        <p>Đây là trang test để kiểm tra việc tạo và download file Word có hoạt động đúng hay không.</p>

        <div class="info-box">
            <strong>Về file test này:</strong><br>
            - File được tạo bằng PHPWord HTML parser<br>
            - Sử dụng font Times New Roman, size 13pt<br>
            - Có tiêu đề, đoạn văn và danh sách<br>
            - Encoding UTF-8, hỗ trợ tiếng Việt
        </div>

        <div class="steps">
            <strong>🔍 Hướng dẫn test:</strong>
            <ol>
                <li>Click nút "📥 Download Test File" bên dưới</li>
                <li>Mở file <code>test_article.docx</code> bằng Microsoft Word</li>
                <li>Kiểm tra xem file có mở được không và nội dung có hiển thị đúng không</li>
                <li>Nếu file mở được → <span class="success">✅ Fix thành công!</span></li>
                <li>Nếu file báo lỗi → <span class="error">❌ Cần điều tra thêm</span></li>
            </ol>
        </div>

        <div>
            <a href="/test-word-download" class="btn">
                📥 Download Test File (Simple)
            </a>
            <a href="/test-real-word-download" class="btn btn-secondary">
                📥 Download Test File (Real HTML)
            </a>
            <a href="/seo/articles/list" class="btn btn-secondary">
                📚 Về Danh Sách Bài Viết
            </a>
        </div>

        <div class="info-box" style="margin-top: 20px;">
            <strong>📊 Sự khác biệt giữa 2 test files:</strong><br>
            <strong>Simple:</strong> HTML đơn giản được hardcode trong script<br>
            <strong>Real HTML:</strong> HTML thật từ database (bài viết ID 22) - test này quan trọng hơn vì giống với file thật!
        </div>

        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee;">
            <p style="font-size: 0.9em; color: #999;">
                💡 <strong>Tip:</strong> Nếu test file hoạt động tốt, các file Word trong danh sách bài viết SEO cũng sẽ hoạt động tốt.
            </p>
        </div>
    </div>
</body>
</html>

