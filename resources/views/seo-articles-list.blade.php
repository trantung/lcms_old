<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Danh sách bài viết SEO</title>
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
            opacity: 0.95;
        }

        .action-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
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

        .btn-secondary {
            background: #28a745;
            color: white;
        }

        .btn-secondary:hover {
            background: #218838;
            transform: translateY(-2px);
        }

        .btn-warning {
            background: #ffc107;
            color: #333;
        }

        .btn-warning:hover {
            background: #e0a800;
            transform: translateY(-2px);
        }

        .btn-info {
            background: #17a2b8;
            color: white;
        }

        .btn-info:hover {
            background: #138496;
            transform: translateY(-2px);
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
            padding: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #f8f9fa;
        }

        th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #dee2e6;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .title-cell {
            font-weight: 600;
            color: #667eea;
            max-width: 300px;
        }

        .keyword-badge {
            display: inline-block;
            padding: 4px 12px;
            background: #e7f3ff;
            color: #0066cc;
            border-radius: 12px;
            font-size: 0.9em;
            font-weight: 600;
        }

        .stat-badge {
            display: inline-block;
            padding: 4px 10px;
            background: #f0f0f0;
            border-radius: 6px;
            font-size: 0.85em;
            margin-right: 5px;
            color: #666;
        }

        .date-cell {
            color: #666;
            font-size: 0.95em;
        }

        .action-cell {
            display: flex;
            gap: 8px;
        }

        .btn-small {
            padding: 6px 12px;
            font-size: 0.9em;
        }

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            padding: 20px;
            background: white;
        }

        .pagination a,
        .pagination span {
            padding: 8px 12px;
            border-radius: 6px;
            text-decoration: none;
            color: #667eea;
            transition: all 0.2s;
        }

        .pagination a:hover {
            background: #667eea;
            color: white;
        }

        .pagination .active {
            background: #667eea;
            color: white;
            font-weight: bold;
        }

        .pagination .disabled {
            color: #ccc;
            cursor: not-allowed;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .empty-state-icon {
            font-size: 4em;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            font-size: 1.5em;
            margin-bottom: 10px;
            color: #333;
        }

        .empty-state p {
            font-size: 1.1em;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            table {
                font-size: 0.9em;
            }
            
            th, td {
                padding: 10px;
            }
            
            .action-bar {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📚 Danh sách bài viết SEO</h1>
            <p>Quản lý các bài viết đã tạo bằng AI</p>
        </div>

        <div class="action-bar">
            <a href="/seo/article-generator" class="btn btn-primary">
                ⬅ Quay lại Generator
            </a>
            <div style="display: flex; gap: 15px; align-items: center;">
                <button onclick="regenerateAllFiles()" class="btn btn-warning">
                    🔄 Regenerate All Word Files
                </button>
                <div style="color: white; font-size: 1.1em; font-weight: 600;">
                    Tổng: {{ $articles->total() }} bài viết
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                📋 Danh sách bài viết
            </div>
            <div class="panel-body">
                @if($articles->count() > 0)
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 60px;">ID</th>
                                <th>Tiêu đề</th>
                                <th style="width: 100px;">AI</th>
                                <th>Từ khóa</th>
                                <th style="width: 150px;">Thống kê</th>
                                <th style="width: 150px;">Ngày tạo</th>
                                <th style="width: 150px;">Hành động</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($articles as $article)
                            <tr>
                                <td>{{ $article->id }}</td>
                                <td class="title-cell">
                                    <div style="margin-bottom: 5px;">{{ $article->title ?: 'Chưa có tiêu đề' }}</div>
                                    <div style="font-size: 0.85em; color: #666; font-weight: normal;">
                                        {{ Str::limit($article->topic, 80) }}
                                    </div>
                                </td>
                                <td style="text-align: center;">
                                    @if($article->ai_provider === 'gemini')
                                        <span style="color: #4285f4; font-weight: 600; font-size: 0.9em;">Gemini</span>
                                    @else
                                        <span style="color: #10a37f; font-weight: 600; font-size: 0.9em;">OpenAI</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="keyword-badge">{{ $article->keyword }}</span>
                                </td>
                                <td>
                                    <div>
                                        <span class="stat-badge">{{ $article->word_count }} từ</span>
                                    </div>
                                    <div style="margin-top: 5px;">
                                        <span class="stat-badge">{{ $article->keyword_percentage }}%</span>
                                    </div>
                                </td>
                                <td class="date-cell">
                                    {{ $article->created_at->format('d/m/Y H:i') }}
                                </td>
                                <td>
                                    <div class="action-cell">
                                        <a href="/seo/articles/{{ $article->id }}" class="btn btn-secondary btn-small">
                                            👁️ Xem
                                        </a>
                                        @if($article->file_path)
                                        <a href="/seo/articles/{{ $article->id }}/download" class="btn btn-success btn-small" title="Tải file Word">
                                            📥
                                        </a>
                                        @endif
                                        <button onclick="regenerateFile({{ $article->id }})" class="btn btn-info btn-small" title="Tạo lại file Word">
                                            🔄
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="pagination">
                        {{ $articles->links('pagination::simple-default') }}
                    </div>
                @else
                    <div class="empty-state">
                        <div class="empty-state-icon">📝</div>
                        <h3>Chưa có bài viết nào</h3>
                        <p>Bắt đầu tạo bài viết SEO đầu tiên của bạn</p>
                        <a href="/seo/article-generator" class="btn btn-primary">
                            ✨ Tạo bài viết mới
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        // CSRF Token for AJAX requests
        const csrfToken = '{{ csrf_token() }}';

        // Regenerate Word file for a specific article
        async function regenerateFile(articleId) {
            if (!confirm(`Bạn có chắc muốn tạo lại file Word cho bài viết ID ${articleId}?`)) {
                return;
            }

            const button = event.target;
            const originalText = button.innerHTML;
            button.innerHTML = '⏳';
            button.disabled = true;

            try {
                const response = await fetch(`/seo/articles/${articleId}/regenerate`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();

                if (data.success) {
                    alert('✅ ' + data.message);
                    location.reload(); // Reload page to show updated file
                } else {
                    alert('❌ ' + data.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('❌ Có lỗi xảy ra: ' + error.message);
            } finally {
                button.innerHTML = originalText;
                button.disabled = false;
            }
        }

        // Regenerate Word files for all articles
        async function regenerateAllFiles() {
            if (!confirm('Bạn có chắc muốn tạo lại TẤT CẢ file Word?\n\nQuá trình này có thể mất vài phút tùy thuộc vào số lượng bài viết.')) {
                return;
            }

            const button = event.target;
            const originalText = button.innerHTML;
            button.innerHTML = '⏳ Đang xử lý...';
            button.disabled = true;

            try {
                const response = await fetch('/seo/articles/regenerate-all', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();

                if (data.success) {
                    let message = `✅ ${data.message}\n\n`;
                    message += `📊 Tổng: ${data.total} bài viết\n`;
                    message += `✔️ Thành công: ${data.success_count}\n`;
                    message += `❌ Thất bại: ${data.failed_count}`;
                    
                    if (data.errors && data.errors.length > 0) {
                        message += '\n\nChi tiết lỗi:\n' + data.errors.join('\n');
                    }
                    
                    alert(message);
                    location.reload(); // Reload page to show updated files
                } else {
                    alert('❌ ' + data.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('❌ Có lỗi xảy ra: ' + error.message);
            } finally {
                button.innerHTML = originalText;
                button.disabled = false;
            }
        }
    </script>
</body>
</html>

