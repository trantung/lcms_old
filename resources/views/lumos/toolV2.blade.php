<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Lumos - Import Câu Hỏi Tool</title>
    @include('lumos.partials.styles')
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🧩 Lumos - Import Câu Hỏi Tool</h1>
            <p>Công cụ import câu hỏi từ Elasticsearch hoặc nhập thủ công</p>
        </div>

        <form id="importForm">
            <div class="form-group">
                <label for="importType">Chọn chế độ import:</label>
                <select id="importType" name="import_type" required>
                    <option value="">-- Chọn chế độ --</option>
                    <option value="es">Import từ Elasticsearch</option>
                    <option value="manual">Nhập thủ công</option>
                </select>
            </div>

            <!-- Form cho Import từ ES -->
            <div class="form-section" id="esForm" style="display: none;">
                <h3>Import từ Elasticsearch</h3>
                <div class="form-group">
                    <label for="emsQuestionId">EMS Question ID:</label>
                    <input type="text" id="emsQuestionId" name="ems_question_id" placeholder="Nhập EMS Question ID">
                </div>
            </div>

            <!-- Form cho Nhập thủ công -->
            <div class="form-section" id="manualForm" style="display: none;">
                <h3>Nhập thủ công</h3>
                <div class="form-group">
                    <label for="readingContent">Nội dung bài đọc:</label>
                    <textarea id="readingContent" name="reading_content" placeholder="Nhập nội dung bài đọc..."></textarea>
                </div>
                <div class="form-group">
                    <label for="questionContent">Nội dung câu hỏi:</label>
                    <textarea id="questionContent" name="question_content" placeholder="Nhập nội dung câu hỏi (nhiều dòng)..."></textarea>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" id="submitBtn">
                <span id="submitText">Gửi</span>
            </button>
        </form>

        <div class="loading" id="loading">
            <p>Đang xử lý...</p>
        </div>

        <div class="error" id="error"></div>

        <div class="response-container" id="responseContainer">
            <div class="response-header">Response JSON:</div>
            <pre class="response-content" id="responseContent"></pre>
        </div>
    </div>

    @include('lumos.partials.scripts')
</body>
</html>

