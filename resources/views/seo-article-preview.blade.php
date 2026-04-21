<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SEO Article Preview - JSON to HTML</title>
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
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            color: white;
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .header p {
            font-size: 1.1em;
            opacity: 0.9;
        }

        .main-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        @media (max-width: 1024px) {
            .main-grid {
                grid-template-columns: 1fr;
            }
        }

        .panel {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
        }

        .panel-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            font-size: 1.3em;
            font-weight: bold;
        }

        .panel-body {
            padding: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        textarea {
            width: 100%;
            min-height: 400px;
            padding: 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            resize: vertical;
            transition: border-color 0.3s;
        }

        textarea:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            flex: 1;
            min-width: 150px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
            transform: translateY(-2px);
        }

        .output-area {
            min-height: 400px;
            max-height: 600px;
            overflow-y: auto;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 2px solid #e9ecef;
        }

        .output-area.empty {
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            font-style: italic;
        }

        /* Styling cho HTML output */
        .article-content h1 {
            font-size: 2em;
            color: #2c3e50;
            margin-bottom: 20px;
            line-height: 1.3;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }

        .article-content h2 {
            font-size: 1.6em;
            color: #34495e;
            margin-top: 30px;
            margin-bottom: 15px;
            line-height: 1.4;
        }

        .article-content h3 {
            font-size: 1.3em;
            color: #555;
            margin-top: 25px;
            margin-bottom: 12px;
            line-height: 1.4;
        }

        .article-content p {
            font-size: 1.05em;
            line-height: 1.8;
            color: #333;
            margin-bottom: 15px;
            text-align: justify;
        }

        .article-content ul {
            margin: 15px 0;
            padding-left: 30px;
        }

        .article-content li {
            font-size: 1.05em;
            line-height: 1.8;
            color: #333;
            margin-bottom: 10px;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }

        .stat-value {
            font-size: 2em;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.9em;
            opacity: 0.9;
        }

        .hidden {
            display: none;
        }

        .loading {
            text-align: center;
            padding: 20px;
            color: #667eea;
        }

        .loading:after {
            content: '...';
            animation: dots 1.5s steps(3, end) infinite;
        }

        @keyframes dots {
            0%, 20% { content: '.'; }
            40% { content: '..'; }
            60%, 100% { content: '...'; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🎨 SEO Article Preview</h1>
            <p>Paste JSON từ API response và xem kết quả HTML</p>
        </div>

        <div class="main-grid">
            <!-- Left Panel: Input -->
            <div class="panel">
                <div class="panel-header">
                    📥 JSON Input
                </div>
                <div class="panel-body">
                    <form id="articleForm">
                        <div class="form-group">
                            <label for="jsonInput">Paste JSON từ API response:</label>
                            <textarea 
                                id="jsonInput" 
                                name="jsonInput" 
                                placeholder='Paste JSON ở đây, ví dụ:
{
  "article": {
    "title": "Tiêu đề bài viết",
    "introduction": "Đoạn mở bài...",
    "sections": [...]
  }
}'></textarea>
                        </div>

                        <div class="btn-group">
                            <button type="submit" class="btn btn-primary">
                                🚀 Render HTML
                            </button>
                            <button type="button" class="btn btn-secondary" onclick="clearAll()">
                                🗑️ Clear
                            </button>
                            <button type="button" class="btn btn-success" onclick="copyHtml()">
                                📋 Copy HTML
                            </button>
                        </div>
                    </form>

                    <div id="errorMessage" class="alert alert-danger hidden"></div>
                    <div id="successMessage" class="alert alert-success hidden"></div>

                    <!-- Statistics -->
                    <div id="statsSection" class="hidden">
                        <div class="stats">
                            <div class="stat-card">
                                <div class="stat-value" id="statWords">0</div>
                                <div class="stat-label">Tổng từ</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-value" id="statKeywords">0</div>
                                <div class="stat-label">Từ khóa</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-value" id="statH2">0</div>
                                <div class="stat-label">H2</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-value" id="statH3">0</div>
                                <div class="stat-label">H3</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Panel: Output -->
            <div class="panel">
                <div class="panel-header">
                    📄 HTML Output
                </div>
                <div class="panel-body">
                    <div id="outputArea" class="output-area empty">
                        Chưa có nội dung. Paste JSON và click "Render HTML" để xem kết quả.
                    </div>
                </div>
            </div>
        </div>

        <!-- Full Width Preview -->
        <div class="panel">
            <div class="panel-header">
                👁️ Preview (Full Width)
            </div>
            <div class="panel-body">
                <div id="previewArea" class="output-area empty">
                    Preview sẽ hiển thị ở đây sau khi render
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentHtml = '';

        // Handle form submit
        document.getElementById('articleForm').addEventListener('submit', function(e) {
            e.preventDefault();
            renderArticle();
        });

        function renderArticle() {
            const jsonInput = document.getElementById('jsonInput').value.trim();
            const errorMessage = document.getElementById('errorMessage');
            const successMessage = document.getElementById('successMessage');
            const outputArea = document.getElementById('outputArea');
            const previewArea = document.getElementById('previewArea');

            // Clear messages
            errorMessage.classList.add('hidden');
            successMessage.classList.add('hidden');

            if (!jsonInput) {
                showError('Vui lòng paste JSON vào ô input!');
                return;
            }

            try {
                // Parse JSON
                let data = JSON.parse(jsonInput);
                
                // Xử lý nếu có data wrapper
                if (data.data && data.data.article) {
                    data = data.data;
                }

                // Lấy article
                const article = data.article || data;

                // Validate
                if (!article.title || !article.sections) {
                    showError('JSON không hợp lệ! Cần có "title" và "sections".');
                    return;
                }

                // Render HTML
                currentHtml = renderArticleHtml(article);

                // Display
                outputArea.innerHTML = '<div class="article-content">' + currentHtml + '</div>';
                outputArea.classList.remove('empty');

                previewArea.innerHTML = '<div class="article-content">' + currentHtml + '</div>';
                previewArea.classList.remove('empty');

                // Show statistics
                if (article.statistics) {
                    showStatistics(article.statistics);
                }

                // Show success
                showSuccess('✅ Render thành công!');

            } catch (error) {
                showError('Lỗi parse JSON: ' + error.message);
                console.error(error);
            }
        }

        function renderArticleHtml(article) {
            let html = '';

            // Title
            if (article.title) {
                html += `<h1>${escapeHtml(article.title)}</h1>\n`;
            }

            // Meta description (không hiển thị trong HTML, chỉ để thông tin)
            if (article.meta_description) {
                html += `<!-- Meta Description: ${escapeHtml(article.meta_description)} -->\n`;
            }

            // Introduction
            if (article.introduction) {
                html += `<p>${escapeHtml(article.introduction)}</p>\n`;
            }

            // Sections
            if (article.sections && Array.isArray(article.sections)) {
                article.sections.forEach(section => {
                    html += renderSection(section);
                });
            }

            return html;
        }

        function renderSection(section) {
            let html = '';

            // H2 Title
            if (section.h2_title) {
                html += `<h2>${escapeHtml(section.h2_title)}</h2>\n`;
            }

            // Content dưới H2
            if (section.content) {
                html += `<p>${escapeHtml(section.content)}</p>\n`;
            }

            // Subsections (H3)
            if (section.subsections && Array.isArray(section.subsections)) {
                section.subsections.forEach(subsection => {
                    html += renderSubsection(subsection);
                });
            }

            // List items
            if (section.list_items && Array.isArray(section.list_items)) {
                html += '<ul>\n';
                section.list_items.forEach(item => {
                    html += `  <li>${escapeHtml(item)}</li>\n`;
                });
                html += '</ul>\n';
            }

            return html;
        }

        function renderSubsection(subsection) {
            let html = '';

            // H3 Title
            if (subsection.h3_title) {
                html += `<h3>${escapeHtml(subsection.h3_title)}</h3>\n`;
            }

            // Paragraphs
            if (subsection.paragraphs && Array.isArray(subsection.paragraphs)) {
                subsection.paragraphs.forEach(paragraph => {
                    html += `<p>${escapeHtml(paragraph)}</p>\n`;
                });
            }

            // List items
            if (subsection.list_items && Array.isArray(subsection.list_items)) {
                html += '<ul>\n';
                subsection.list_items.forEach(item => {
                    html += `  <li>${escapeHtml(item)}</li>\n`;
                });
                html += '</ul>\n';
            }

            return html;
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function showError(message) {
            const errorMessage = document.getElementById('errorMessage');
            errorMessage.textContent = message;
            errorMessage.classList.remove('hidden');
        }

        function showSuccess(message) {
            const successMessage = document.getElementById('successMessage');
            successMessage.textContent = message;
            successMessage.classList.remove('hidden');
            setTimeout(() => {
                successMessage.classList.add('hidden');
            }, 3000);
        }

        function showStatistics(stats) {
            document.getElementById('statWords').textContent = stats.total_words || 0;
            document.getElementById('statKeywords').textContent = stats.keyword_count || 0;
            document.getElementById('statH2').textContent = stats.h2_count || 0;
            document.getElementById('statH3').textContent = stats.h3_count || 0;
            document.getElementById('statsSection').classList.remove('hidden');
        }

        function clearAll() {
            document.getElementById('jsonInput').value = '';
            document.getElementById('outputArea').innerHTML = 'Chưa có nội dung. Paste JSON và click "Render HTML" để xem kết quả.';
            document.getElementById('outputArea').classList.add('empty');
            document.getElementById('previewArea').innerHTML = 'Preview sẽ hiển thị ở đây sau khi render';
            document.getElementById('previewArea').classList.add('empty');
            document.getElementById('errorMessage').classList.add('hidden');
            document.getElementById('successMessage').classList.add('hidden');
            document.getElementById('statsSection').classList.add('hidden');
            currentHtml = '';
        }

        function copyHtml() {
            if (!currentHtml) {
                showError('Chưa có HTML để copy! Hãy render trước.');
                return;
            }

            navigator.clipboard.writeText(currentHtml).then(() => {
                showSuccess('✅ Đã copy HTML vào clipboard!');
            }).catch(err => {
                showError('Không thể copy: ' + err.message);
            });
        }

        // Load example on Alt+E
        document.addEventListener('keydown', function(e) {
            if (e.altKey && e.key === 'e') {
                loadExample();
            }
        });

        function loadExample() {
            const example = {
                "article": {
                    "title": "Học tiếng Anh - Chìa khóa mở cánh cửa thành công",
                    "meta_description": "Khám phá lợi ích tuyệt vời khi học tiếng Anh",
                    "introduction": "Học tiếng Anh không chỉ là một kỹ năng cần thiết mà còn là chìa khóa mở ra vô vàn cơ hội trong cuộc sống và sự nghiệp.",
                    "sections": [
                        {
                            "h2_title": "Lợi ích trong sự nghiệp",
                            "content": "Trong môi trường làm việc hiện đại, tiếng Anh đã trở thành yêu cầu bắt buộc.",
                            "subsections": [
                                {
                                    "h3_title": "Tăng thu nhập",
                                    "paragraphs": [
                                        "Những người thành thạo tiếng Anh thường có mức lương cao hơn 30-50%.",
                                        "Bạn có thể tiếp cận các khóa học trực tuyến chất lượng cao."
                                    ]
                                }
                            ]
                        },
                        {
                            "h2_title": "Kết luận",
                            "content": "Học tiếng Anh là khoản đầu tư xứng đáng cho tương lai.",
                            "list_items": [
                                "Nâng cao cơ hội nghề nghiệp",
                                "Mở rộng kiến thức",
                                "Phát triển tư duy",
                                "Tự tin giao tiếp"
                            ]
                        }
                    ],
                    "statistics": {
                        "total_words": 1065,
                        "keyword_count": 14,
                        "h2_count": 3,
                        "h3_count": 3
                    }
                }
            };

            document.getElementById('jsonInput').value = JSON.stringify(example, null, 2);
            showSuccess('✅ Đã load example! Click "Render HTML" để xem.');
        }
    </script>
</body>
</html>

