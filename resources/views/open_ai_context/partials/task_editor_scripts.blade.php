<script>
document.addEventListener('DOMContentLoaded', function() {
    // DOM elements
    const tasksContainer = document.getElementById('tasks-editor-container');
    const addTaskBtn = document.getElementById('add-task-btn');
    const tasksHidden = document.getElementById('tasks-hidden');
    
    // Initialize tasks from hidden input
    initializeTasks();
    
    // Add task button event
    addTaskBtn.addEventListener('click', function() {
        addNewTask('', true); // true = should focus
        updateTasksValue();
    });
    
    // Initialize tasks from hidden input
    function initializeTasks() {
        let tasks = [];
        try {
            tasks = JSON.parse(tasksHidden.value);
        } catch (e) {
            tasks = [];
        }

        console.log(tasks);
        
        // Clear container first
        tasksContainer.innerHTML = '';
        
        // If no tasks, add an empty one
        if (tasks.length === 0) {
            addNewTask('', false); // false = don't focus on initialization
        } else {
            // Add each task
            tasks.forEach(task => {
                addNewTask(task, false); // false = don't focus on initialization
            });
        }
    }
    
    // Add a new task input
    function addNewTask(value, shouldFocus = false) {
        const taskItem = document.createElement('div');
        taskItem.className = 'task-item mb-2';
        taskItem.innerHTML = `
            <div class="flex gap-2">
                <input type="text" class="flex-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent task-input-not-ai" value="${value.replace(/"/g, '&quot;')}" placeholder="Nhiệm vụ...">
                <button type="button" class="px-3 py-2 border border-red-300 text-red-600 rounded-lg text-sm font-medium hover:bg-red-50 transition-colors remove-task-btn">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        `;
        
        tasksContainer.appendChild(taskItem);
        
        // Initialize Lucide icons for new elements
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        
        // Add remove event
        const removeBtn = taskItem.querySelector('.remove-task-btn');
        removeBtn.addEventListener('click', function() {
            taskItem.remove();
            updateTasksValue();
        });
        
        // Add input change event
        const input = taskItem.querySelector('.task-input-not-ai');
        input.addEventListener('input', updateTasksValue);
        
        // Only focus if explicitly requested (when user clicks add button)
        if (shouldFocus) {
            input.focus();
        }
    }
    
    // Update hidden input with tasks array
    function updateTasksValue() {
        const taskInputs = document.querySelectorAll('.task-input-not-ai');
        const tasks = Array.from(taskInputs).map(input => input.value.trim()).filter(value => value !== '');
        tasksHidden.value = JSON.stringify(tasks);
    }
    
    $(document).ready(function() {
        $('#categories').select2({
            placeholder: "Chọn danh mục",
            allowClear: true
        });
    });
});
</script>
