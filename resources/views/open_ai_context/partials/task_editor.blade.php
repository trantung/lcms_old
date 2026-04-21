<div class="mb-6">
    <label class="block text-sm font-semibold text-slate-700 mb-2">Tasks <span class="text-red-500">*</span></label>
    <div class="border border-slate-200 rounded-lg overflow-hidden">
        <div class="p-4">
            <div id="tasks-editor-container">
                <!-- Tasks will be added here dynamically -->
            </div>
            <button type="button" class="mt-3 flex items-center gap-2 px-4 py-2 border border-blue-300 text-blue-600 rounded-lg text-sm font-medium hover:bg-blue-50 transition-colors" id="add-task-btn">
                <i data-lucide="plus" class="w-4 h-4"></i>
                Thêm nhiệm vụ
            </button>
        </div>
    </div>
    
    <!-- Hidden input that will store the JSON array of tasks -->
    <input type="hidden" id="tasks-hidden" name="tasks" value="{{ old('tasks', json_encode($tasks ?? [])) }}">

    @error('tasks')
        <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
    @enderror
</div>
