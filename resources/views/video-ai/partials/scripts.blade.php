<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/codemirror.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/mode/javascript/javascript.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/addon/edit/matchbrackets.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/addon/lint/lint.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/addon/lint/json-lint.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize CodeMirror
        var editor = CodeMirror.fromTextArea(document.getElementById('json-editor'), {
            mode: "application/json",
            theme: "monokai",
            lineNumbers: true,
            matchBrackets: true,
            autoCloseBrackets: true,
            indentUnit: 4,
            tabSize: 4,
            indentWithTabs: false,
            gutters: ["CodeMirror-lint-markers"],
            lint: true
        });
        
        // Format JSON button
        document.getElementById('format-json').addEventListener('click', function() {
            try {
                const jsonContent = editor.getValue();
                const parsedJson = JSON.parse(jsonContent);
                // Use pretty printing with 4 spaces indentation
                const formattedJson = JSON.stringify(parsedJson, null, 4);
                editor.setValue(formattedJson);
            } catch (e) {
                alert('Invalid JSON: ' + e.message);
            }
        });
        
        // Form submission
        document.querySelector('form').addEventListener('submit', function() {
            // Update textarea with CodeMirror content before submit
            document.getElementById('json-editor').value = editor.getValue();
        });
    });
</script>