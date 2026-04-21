<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $article->title ?: 'Chi tiết bài viết SEO' }}</title>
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

        .action-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: white;
            color: #667eea;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.3);
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
            transform: translateY(-2px);
        }

        .panel {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
            margin-bottom: 20px;
        }

        .panel-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            font-size: 1.3em;
            font-weight: bold;
        }

        .panel-body {
            padding: 30px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }

        .info-label {
            font-size: 0.9em;
            color: #666;
            margin-bottom: 5px;
        }

        .info-value {
            font-size: 1.2em;
            font-weight: 600;
            color: #333;
        }

        .keyword-badge {
            display: inline-block;
            padding: 6px 14px;
            background: #e7f3ff;
            color: #0066cc;
            border-radius: 12px;
            font-size: 1em;
            font-weight: 600;
        }

        .article-content {
            line-height: 1.8;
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

        .structure-display {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .h2-structure {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
        }

        .h2-structure-title {
            font-weight: 600;
            color: #667eea;
            margin-bottom: 10px;
            font-size: 1.1em;
        }

        .h3-structure {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 6px;
            margin-left: 20px;
            margin-top: 8px;
            border-left: 3px solid #28a745;
        }

        .h3-structure-title {
            font-weight: 600;
            color: #28a745;
            font-size: 0.95em;
        }

        .note-text {
            font-size: 0.9em;
            color: #666;
            font-style: italic;
            margin-top: 5px;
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

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .hidden {
            display: none !important;
        }

        @media (max-width: 768px) {
            .action-bar {
                flex-direction: column;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📄 Chi tiết bài viết SEO</h1>
        </div>

        <div class="action-bar">
            <a href="/seo/articles/list" class="btn btn-primary">
                ⬅ Quay lại danh sách
            </a>
            <div style="display: flex; gap: 10px;">
                <button class="btn btn-success" onclick="copyHtml()">
                    📋 Copy HTML
                </button>
                @if($article->file_path)
                <a href="/seo/articles/{{ $article->id }}/download" class="btn btn-secondary">
                    📥 Tải File Word
                </a>
                @endif
            </div>
        </div>

        <div id="copySuccess" class="alert alert-success hidden">
            ✅ Đã copy HTML vào clipboard!
        </div>

        <!-- Info Panel -->
        <div class="panel">
            <div class="panel-header">
                ℹ️ Thông tin bài viết
            </div>
            <div class="panel-body">
                <div class="info-grid">
                    <div class="info-card">
                        <div class="info-label">ID</div>
                        <div class="info-value">#{{ $article->id }}</div>
                    </div>
                    <div class="info-card">
                        <div class="info-label">AI Provider</div>
                        <div class="info-value">
                            @if($article->ai_provider === 'gemini')
                                <span style="color: #4285f4; font-weight: 600;">🤖 Gemini</span>
                            @else
                                <span style="color: #10a37f; font-weight: 600;">🤖 OpenAI</span>
                            @endif
                        </div>
                    </div>
                    <div class="info-card">
                        <div class="info-label">Từ khóa</div>
                        <div class="info-value">
                            <span class="keyword-badge">{{ $article->keyword }}</span>
                        </div>
                    </div>
                    <div class="info-card">
                        <div class="info-label">Số lượng từ</div>
                        <div class="info-value">{{ $article->word_count }} từ</div>
                    </div>
                    <div class="info-card">
                        <div class="info-label">% Từ khóa</div>
                        <div class="info-value">{{ $article->keyword_percentage }}%</div>
                    </div>
                    <div class="info-card">
                        <div class="info-label">Token Input</div>
                        <div class="info-value">{{ $article->token_input }}</div>
                    </div>
                    <div class="info-card">
                        <div class="info-label">Token Output</div>
                        <div class="info-value">{{ $article->token_output }}</div>
                    </div>
                    <div class="info-card">
                        <div class="info-label">Total Tokens</div>
                        <div class="info-value">{{ $article->tokens_used }}</div>
                    </div>
                    <div class="info-card">
                        <div class="info-label">Ngày tạo</div>
                        <div class="info-value" style="font-size: 1em;">{{ $article->created_at->format('d/m/Y H:i') }}</div>
                    </div>
                </div>

                <div class="info-card" style="margin-bottom: 20px;">
                    <div class="info-label">Chủ đề</div>
                    <div class="info-value" style="font-size: 1em; font-weight: normal; margin-top: 10px;">
                        {{ $article->topic }}
                    </div>
                </div>

                <div class="structure-display">
                    <h3 style="margin-bottom: 15px; color: #333;">📋 Cấu trúc H2/H3</h3>
                    @foreach($article->h2_h3_structure as $index => $h2)
                        <div class="h2-structure">
                            <div class="h2-structure-title">H2 #{{ $index + 1 }}: {{ $h2['title'] }}</div>
                            @if(!empty($h2['note']))
                                <div class="note-text">📝 {{ $h2['note'] }}</div>
                            @endif
                            
                            @if(!empty($h2['h3_sections']))
                                @foreach($h2['h3_sections'] as $h3Index => $h3)
                                    <div class="h3-structure">
                                        <div class="h3-structure-title">H3 #{{ $h3Index + 1 }}: {{ $h3['title'] }}</div>
                                        @if(!empty($h3['note']))
                                            <div class="note-text">📝 {{ $h3['note'] }}</div>
                                        @endif
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- HTML Content Panel -->
        <div class="panel">
            <div class="panel-header">
                🎨 Nội dung HTML
            </div>
            <div class="panel-body">
                <div class="article-content" id="articleContent">
                    {!! $article->html_content !!}
                </div>
            </div>
        </div>
    </div>

    <script>
        function copyHtml() {
            const htmlContent = document.getElementById('articleContent').innerHTML;
            
            navigator.clipboard.writeText(htmlContent).then(() => {
                const successAlert = document.getElementById('copySuccess');
                successAlert.classList.remove('hidden');
                
                setTimeout(() => {
                    successAlert.classList.add('hidden');
                }, 3000);
            }).catch(err => {
                alert('Không thể copy: ' + err.message);
            });
        }
    </script>
</body>
</html>

