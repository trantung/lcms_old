<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SEO Article Generator - AI Powered</title>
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
            max-width: 1600px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            color: white;
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 2.8em;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .header p {
            font-size: 1.2em;
            opacity: 0.95;
        }

        .main-grid {
            display: grid;
            grid-template-columns: 450px 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        @media (max-width: 1200px) {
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
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .panel-body {
            padding: 25px;
            max-height: 80vh;
            overflow-y: auto;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 1.05em;
        }

        input[type="text"],
        input[type="number"],
        textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 1em;
            transition: all 0.3s;
            font-family: inherit;
        }

        input[type="text"]:focus,
        input[type="number"]:focus,
        textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        textarea {
            min-height: 100px;
            resize: vertical;
            font-family: inherit;
        }

        .btn {
            padding: 14px 30px;
            border: none;
            border-radius: 8px;
            font-size: 1.05em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            width: 100%;
            justify-content: center;
        }

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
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
        }

        .btn-danger {
            background: #dc3545;
            color: white;
            padding: 8px 16px;
            font-size: 0.9em;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .btn-add {
            background: #17a2b8;
            color: white;
            margin-top: 10px;
        }

        .btn-add:hover {
            background: #138496;
        }

        .btn-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .btn-group .btn {
            flex: 1;
            min-width: 140px;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            animation: slideIn 0.3s;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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

        .hidden {
            display: none !important;
        }

        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }
        
        .loading-overlay:not(.hidden) {
            display: flex;
        }

        .loading-content {
            background: white;
            padding: 40px;
            border-radius: 12px;
            text-align: center;
            max-width: 400px;
        }

        .spinner {
            width: 60px;
            height: 60px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .loading-text {
            font-size: 1.2em;
            color: #333;
            margin-bottom: 10px;
        }

        .loading-subtext {
            font-size: 0.9em;
            color: #666;
        }

        .output-area {
            min-height: 500px;
            max-height: 700px;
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
            text-align: center;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 4px 10px rgba(102, 126, 234, 0.3);
        }

        .stat-value {
            font-size: 2.5em;
            font-weight: bold;
            margin-bottom: 5px;
            line-height: 1;
        }

        .stat-label {
            font-size: 0.95em;
            opacity: 0.95;
        }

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
        }

        .article-content h3 {
            font-size: 1.3em;
            color: #555;
            margin-top: 25px;
            margin-bottom: 12px;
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

        .input-hint {
            font-size: 0.9em;
            color: #666;
            margin-top: 5px;
            font-style: italic;
        }

        .progress-bar {
            width: 100%;
            height: 6px;
            background: #e9ecef;
            border-radius: 3px;
            overflow: hidden;
            margin-top: 15px;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            width: 0%;
            transition: width 0.3s;
            animation: progress 30s linear;
        }

        @keyframes progress {
            0% { width: 0%; }
            100% { width: 100%; }
        }

        /* H2/H3 Structure Builder */
        .structure-builder {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
        }

        .h2-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            border: 2px solid #667eea;
        }

        .h2-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            font-weight: bold;
            color: #667eea;
        }

        .h3-item {
            background: #f0f0f0;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 10px;
            margin-left: 20px;
            border-left: 3px solid #28a745;
        }

        .h3-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
            font-weight: 600;
            color: #28a745;
        }

        .input-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        @media (max-width: 768px) {
            .input-row {
                grid-template-columns: 1fr;
            }
        }

        .list-link {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }

        .list-link .btn {
            background: white;
            color: #667eea;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }

        .list-link .btn:hover {
            background: #f8f9fa;
        }
    </style>
</head>
<body>
    <div class="list-link">
        <a href="/seo/articles/list" class="btn">
            📋 Danh sách bài viết
        </a>
    </div>

    <div class="container">
        <div class="header">
            <h1>🤖 AI SEO Article Generator</h1>
            <p>Tạo bài viết SEO chuyên nghiệp với AI - Cấu hình chi tiết H2/H3</p>
        </div>

        <div class="main-grid">
            <!-- Left Panel: Input Form -->
            <div class="panel">
                <div class="panel-header">
                    📝 Thông Tin Bài Viết
                </div>
                <div class="panel-body">
                    <form id="generateForm">
                        <div class="form-group">
                            <label for="topic">Chủ đề bài viết: <span style="color: red;">*</span></label>
                            <textarea 
                                id="topic" 
                                name="topic" 
                                placeholder="Ví dụ: Lợi ích của việc học tiếng Anh trong thời đại 4.0"
                                required></textarea>
                            <div class="input-hint">Nhập chủ đề chi tiết, rõ ràng</div>
                        </div>

                        <div class="form-group">
                            <label for="keyword">Từ khóa SEO: <span style="color: red;">*</span></label>
                            <input 
                                type="text" 
                                id="keyword" 
                                name="keyword" 
                                placeholder="Ví dụ: học tiếng Anh"
                                required>
                        </div>

                        <div class="input-row">
                            <div class="form-group">
                                <label for="wordCount">Số lượng từ: <span style="color: red;">*</span></label>
                                <input 
                                    type="number" 
                                    id="wordCount" 
                                    name="wordCount" 
                                    value="1000"
                                    min="300"
                                    max="5000"
                                    required>
                                <div class="input-hint">300-5000 từ</div>
                            </div>

                            <div class="form-group">
                                <label for="keywordPercentage">% Từ khóa: <span style="color: red;">*</span></label>
                                <input 
                                    type="number" 
                                    id="keywordPercentage" 
                                    name="keywordPercentage" 
                                    value="1.4"
                                    min="0.5"
                                    max="5"
                                    step="0.1"
                                    required>
                                <div class="input-hint">0.5-5%</div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="aiModel">AI Model: <span style="color: red;">*</span></label>
                            <select 
                                id="aiModel" 
                                name="aiModel" 
                                style="width: 100%; padding: 12px 15px; border: 2px solid #ddd; border-radius: 8px; font-size: 1em;"
                                required>
                                <option value="gpt-4.1">OpenAI GPT-4.1 (Balanced)</option>
                                <option value="gpt-5-nano">OpenAI GPT-5 Nano (Fast)</option>
                                <option value="gpt-5-mini">OpenAI GPT-5 Mini (Advanced)</option>
                            </select>
                            <div class="input-hint">Chọn AI model để tạo bài viết</div>
                        </div>

                        <div class="form-group">
                            <label>Cấu trúc H2/H3:</label>
                            <button type="button" class="btn btn-add" onclick="addH2()">
                                ➕ Thêm H2
                            </button>
                            <div id="h2Container" class="structure-builder">
                                <p style="color: #666; font-style: italic;">Chưa có H2 nào. Click "Thêm H2" để bắt đầu.</p>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary" id="generateBtn">
                            <span>🚀 Tạo Bài Viết AI</span>
                        </button>
                    </form>

                    <div id="generateError" class="alert alert-danger hidden"></div>
                    <div id="generateSuccess" class="alert alert-success hidden"></div>
                </div>
            </div>

            <!-- Right Panel: Results -->
            <div class="panel">
                <div class="panel-header">
                    <span>📊 Kết Quả</span>
                    <div class="btn-group" style="margin: 0;">
                        <button class="btn btn-success" onclick="copyHtml()" id="copyHtmlBtn" disabled>
                            📋 Copy HTML
                        </button>
                    </div>
                </div>
                <div class="panel-body">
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
                            <div class="stat-card">
                                <div class="stat-value" id="statTokens">0</div>
                                <div class="stat-label">Tokens</div>
                            </div>
                        </div>
                    </div>

                    <!-- HTML Output Area -->
                    <div id="outputArea" class="output-area empty">
                        <div>
                            <p style="font-size: 1.2em; margin-bottom: 10px;">🎯 Sẵn sàng tạo bài viết!</p>
                            <p>Nhập thông tin bên trái, click "Tạo Bài Viết AI"</p>
                            <p style="margin-top: 15px; font-size: 0.9em;">⏱️ Thời gian xử lý: 10-30 giây</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="loading-overlay hidden">
        <div class="loading-content">
            <div class="spinner"></div>
            <div class="loading-text">⚡ AI đang tạo bài viết...</div>
            <div class="loading-subtext">Vui lòng đợi 10-30 giây</div>
            <div class="progress-bar">
                <div class="progress-fill" id="progressFill"></div>
            </div>
        </div>
    </div>

    <script>
        let currentResponse = null;
        let currentHtml = '';
        let h2Counter = 0;

        // Ensure loading overlay is hidden on page load
        document.addEventListener('DOMContentLoaded', function() {
            const loadingOverlay = document.getElementById('loadingOverlay');
            if (loadingOverlay) {
                loadingOverlay.classList.add('hidden');
                loadingOverlay.style.display = 'none';
            }
        });

        // Add H2 section
        function addH2() {
            h2Counter++;
            const h2Id = 'h2_' + h2Counter;
            
            const h2Html = `
                <div class="h2-item" id="${h2Id}">
                    <div class="h2-header">
                        <span>📌 H2 #${h2Counter}</span>
                        <button type="button" class="btn btn-danger" onclick="removeH2('${h2Id}')">✖ Xóa</button>
                    </div>
                    <div class="form-group">
                        <label>Tiêu đề H2:</label>
                        <input type="text" class="h2-title" placeholder="Nhập tiêu đề H2" required>
                    </div>
                    <div class="form-group">
                        <label>Ghi chú H2:</label>
                        <textarea class="h2-note" placeholder="Ghi chú cho phần này (VD: đưa ra bảng, liệt kê...)" rows="2"></textarea>
                    </div>
                    <button type="button" class="btn btn-add" onclick="addH3('${h2Id}')">
                        ➕ Thêm H3 cho H2 này
                    </button>
                    <div class="h3-container"></div>
                </div>
            `;
            
            const container = document.getElementById('h2Container');
            if (container.querySelector('p')) {
                container.innerHTML = '';
            }
            container.insertAdjacentHTML('beforeend', h2Html);
        }

        // Remove H2
        function removeH2(h2Id) {
            const element = document.getElementById(h2Id);
            if (element) {
                element.remove();
            }
            
            // Check if empty
            const container = document.getElementById('h2Container');
            if (!container.querySelector('.h2-item')) {
                container.innerHTML = '<p style="color: #666; font-style: italic;">Chưa có H2 nào. Click "Thêm H2" để bắt đầu.</p>';
            }
        }

        // Add H3 subsection
        function addH3(h2Id) {
            const h2Element = document.getElementById(h2Id);
            const h3Container = h2Element.querySelector('.h3-container');
            const h3Count = h3Container.querySelectorAll('.h3-item').length + 1;
            const h3Id = h2Id + '_h3_' + h3Count;
            
            const h3Html = `
                <div class="h3-item" id="${h3Id}">
                    <div class="h3-header">
                        <span>📎 H3 #${h3Count}</span>
                        <button type="button" class="btn btn-danger" onclick="removeH3('${h3Id}')">✖</button>
                    </div>
                    <div class="form-group">
                        <label>Tiêu đề H3:</label>
                        <input type="text" class="h3-title" placeholder="Nhập tiêu đề H3" required>
                    </div>
                    <div class="form-group">
                        <label>Ghi chú H3:</label>
                        <textarea class="h3-note" placeholder="Ghi chú cho phần này" rows="2"></textarea>
                    </div>
                </div>
            `;
            
            h3Container.insertAdjacentHTML('beforeend', h3Html);
        }

        // Remove H3
        function removeH3(h3Id) {
            const element = document.getElementById(h3Id);
            if (element) {
                element.remove();
            }
        }

        // Collect H2/H3 structure
        function collectStructure() {
            const structure = [];
            const h2Items = document.querySelectorAll('.h2-item');
            
            h2Items.forEach((h2Item) => {
                const h2Title = h2Item.querySelector('.h2-title').value.trim();
                const h2Note = h2Item.querySelector('.h2-note').value.trim();
                
                if (!h2Title) {
                    throw new Error('Vui lòng nhập tiêu đề cho tất cả H2!');
                }
                
                const h2Data = {
                    title: h2Title,
                    note: h2Note,
                    h3_sections: []
                };
                
                const h3Items = h2Item.querySelectorAll('.h3-item');
                h3Items.forEach((h3Item) => {
                    const h3Title = h3Item.querySelector('.h3-title').value.trim();
                    const h3Note = h3Item.querySelector('.h3-note').value.trim();
                    
                    if (!h3Title) {
                        throw new Error('Vui lòng nhập tiêu đề cho tất cả H3!');
                    }
                    
                    h2Data.h3_sections.push({
                        title: h3Title,
                        note: h3Note
                    });
                });
                
                structure.push(h2Data);
            });
            
            return structure;
        }

        // Handle form submit
        document.getElementById('generateForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            await generateArticle();
        });

        async function generateArticle() {
            const topic = document.getElementById('topic').value.trim();
            const keyword = document.getElementById('keyword').value.trim();
            const wordCount = parseInt(document.getElementById('wordCount').value);
            const keywordPercentage = parseFloat(document.getElementById('keywordPercentage').value);
            const aiModel = document.getElementById('aiModel').value;

            // Validate
            if (!topic || !keyword) {
                showError('Vui lòng nhập đầy đủ Topic và Keyword!');
                return;
            }

            // Collect H2/H3 structure
            let structure = [];
            try {
                structure = collectStructure();
                if (structure.length === 0) {
                    showError('Vui lòng thêm ít nhất 1 H2!');
                    return;
                }
            } catch (error) {
                showError(error.message);
                return;
            }

            // Show loading
            showLoading();
            clearMessages();

            // Reset progress bar
            const progressFill = document.getElementById('progressFill');
            progressFill.style.animation = 'none';
            setTimeout(() => {
                progressFill.style.animation = 'progress 30s linear';
            }, 10);

            try {
                // Call API
                const response = await fetch('/api/fe/seo/generate-article', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    credentials: 'same-origin', // Gửi cookie session
                    body: JSON.stringify({ 
                        topic, 
                        keyword,
                        word_count: wordCount,
                        keyword_percentage: keywordPercentage,
                        h2_h3_structure: structure,
                        ai_model: aiModel
                    })
                });

                const data = await response.json();

                hideLoading();

                if (data.status && data.code === 200) {
                    currentResponse = data;
                    displayResults(data);
                    showSuccess('✅ Tạo bài viết thành công!');
                } else {
                    showError('❌ Lỗi: ' + (data.message || 'Không thể tạo bài viết'));
                }

            } catch (error) {
                hideLoading();
                showError('❌ Lỗi kết nối: ' + error.message);
                console.error(error);
            }
        }

        function displayResults(data) {
            const outputArea = document.getElementById('outputArea');
            const article = data.data.article;

            // Render HTML directly
            currentHtml = renderArticleHtml(article);
            outputArea.innerHTML = '<div class="article-content">' + currentHtml + '</div>';
            outputArea.classList.remove('empty');

            // Show statistics
            if (article.statistics) {
                showStatistics(article.statistics, data.data.tokens_used);
            }

            // Enable buttons
            document.getElementById('copyHtmlBtn').disabled = false;
        }

        function showStatistics(stats, tokens) {
            document.getElementById('statWords').textContent = stats.total_words || 0;
            document.getElementById('statKeywords').textContent = stats.keyword_count || 0;
            document.getElementById('statH2').textContent = stats.h2_count || 0;
            document.getElementById('statH3').textContent = stats.h3_count || 0;
            document.getElementById('statTokens').textContent = tokens || 0;
            document.getElementById('statsSection').classList.remove('hidden');
        }

        function copyHtml() {
            if (!currentHtml) {
                showError('Chưa có HTML để copy!');
                return;
            }

            navigator.clipboard.writeText(currentHtml).then(() => {
                showSuccess('✅ Đã copy HTML vào clipboard!');
            }).catch(err => {
                showError('Không thể copy: ' + err.message);
            });
        }

        function renderArticleHtml(article) {
            let html = '';

            if (article.title) {
                html += `<h1>${escapeHtml(article.title)}</h1>\n`;
            }

            if (article.introduction) {
                html += `<p>${escapeHtml(article.introduction)}</p>\n`;
            }

            if (article.sections && Array.isArray(article.sections)) {
                article.sections.forEach(section => {
                    html += renderSection(section);
                });
            }

            return html;
        }

        function renderSection(section) {
            let html = '';

            if (section.h2_title) {
                html += `<h2>${escapeHtml(section.h2_title)}</h2>\n`;
            }

            // Handle paragraphs for H2 (new structure)
            if (section.paragraphs && Array.isArray(section.paragraphs)) {
                section.paragraphs.forEach(paragraph => {
                    html += `<p>${escapeHtml(paragraph)}</p>\n`;
                });
            }

            // Handle content for H2 (old structure - for backward compatibility)
            if (section.content && !section.paragraphs) {
                html += `<p>${escapeHtml(section.content)}</p>\n`;
            }

            if (section.subsections && Array.isArray(section.subsections)) {
                section.subsections.forEach(subsection => {
                    if (subsection.h3_title) {
                        html += `<h3>${escapeHtml(subsection.h3_title)}</h3>\n`;
                    }

                    if (subsection.paragraphs && Array.isArray(subsection.paragraphs)) {
                        subsection.paragraphs.forEach(paragraph => {
                            html += `<p>${escapeHtml(paragraph)}</p>\n`;
                        });
                    }

                    if (subsection.list_items && Array.isArray(subsection.list_items)) {
                        html += '<ul>\n';
                        subsection.list_items.forEach(item => {
                            html += `  <li>${escapeHtml(item)}</li>\n`;
                        });
                        html += '</ul>\n';
                    }
                });
            }

            if (section.list_items && Array.isArray(section.list_items)) {
                html += '<ul>\n';
                section.list_items.forEach(item => {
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

        function showLoading() {
            const loadingOverlay = document.getElementById('loadingOverlay');
            loadingOverlay.classList.remove('hidden');
            loadingOverlay.style.display = 'flex';
            document.getElementById('generateBtn').disabled = true;
        }

        function hideLoading() {
            const loadingOverlay = document.getElementById('loadingOverlay');
            loadingOverlay.classList.add('hidden');
            loadingOverlay.style.display = 'none';
            document.getElementById('generateBtn').disabled = false;
        }

        function showError(message) {
            const el = document.getElementById('generateError');
            el.textContent = message;
            el.classList.remove('hidden');
            setTimeout(() => el.classList.add('hidden'), 5000);
        }

        function showSuccess(message) {
            const el = document.getElementById('generateSuccess');
            el.textContent = message;
            el.classList.remove('hidden');
            setTimeout(() => el.classList.add('hidden'), 5000);
        }

        function clearMessages() {
            document.getElementById('generateError').classList.add('hidden');
            document.getElementById('generateSuccess').classList.add('hidden');
        }
    </script>
</body>
</html>
