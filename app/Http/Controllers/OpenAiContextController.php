<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\OpenAiContext;
use App\Models\Case1;
use App\Models\Case3;
use App\Models\CommonContext;
use Illuminate\Support\Facades\Validator;
use Storage;
use App\Models\Category;

class OpenAiContextController extends Controller
{
    public function index()
    {
        $openAiContexts = OpenAiContext::with('categories')->paginate(10); // eager load categories
        $categories = Category::all();
    
        return view('open_ai_context.index', compact('openAiContexts', 'categories'));
    }

    public function create()
    {
        $tasks = [];
        $categories = Category::all();
    
        return view('open_ai_context.create', compact('tasks', 'categories'));
    }

    // Add this method to your controller to handle the tasks array
    private function processTasks($request)
    {
        $tasks = json_decode($request->input('tasks', '[]'), true);
        
        // You can store the tasks as JSON in your database
        // or handle them however you need
        
        return $tasks;
    }

    public function store(Request $request)
    {
        $tasks = $this->processTasks($request);
        $validator = Validator::make($request->all(), [
            'prompt' => 'required',
            'system_role' => 'required',
            'user_role' => 'required',
            'context' => 'required',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }
        $data['prompt'] = $request->prompt;
        $data['task1'] = $request->task1;
        $data['task2'] = $request->task2;
        $data['task3'] = $request->task3;
        $data['system_role'] = $request->system_role;
        $data['user_role'] = $request->user_role;
        $data['context'] = $request->context;

        $taskContent = [
            'task1' => $request->task1,
            'task2' => $request->task2,
            'task3' => $request->task3,
        ];
        $task_content = json_encode($taskContent);
        $data['user_prompt'] = $request->prompt;
        $tasks = json_decode($request->tasks, true);
        $data['tasks'] = $tasks;
        // $context_ai = Case3::autoBuildSystemFromOpenAI($data);
        $response = Case3::autoBuildSystemFromOpenAI($data);
        $context_ai = $response['message'];
        $greeting = Case3::generateGreetingFromOpenAI($request->prompt, $request->context, $request->system_role, $request->user_role);
        // $context_ai = Case1::getContent($data);
        $context = OpenAiContext::create([
            'prompt' => $request->prompt,
            'system_role' => $request->system_role,
            'user_role' => $request->user_role,
            'context' => $request->context,
            'context_ai' => $context_ai,
            'greeting' => $greeting,
            'tasks' => json_encode(['tasks' => $tasks]),
            'level' => json_encode($request->level),
            'status' => $request->status,
        ]);
        
        if ($request->has('categories')) {
            $context->categories()->sync($request->categories);
        }

        return redirect()->route('open_ai_context.index')->with('success', 'Context đã được tạo thành công.');
    }

    public function edit($id)
    {
        $openAiContext = OpenAiContext::with('categories')->findOrFail($id);
        $tasks = json_decode($openAiContext->tasks, true)['tasks'] ?? [];
        $categories = Category::all();
        $selectedCategoryIds = $openAiContext->categories->pluck('id')->toArray();
    
        return view('open_ai_context.edit', compact('openAiContext', 'tasks', 'categories', 'selectedCategoryIds'));
    }

    public function update(Request $request, $id)
    {
        // todo a tung
        $tasks = $this->processTasks($request);
        $openAiContext = OpenAiContext::findOrFail($id);
        $validator = Validator::make($request->all(), [
            'prompt' => 'required',
            'system_role' => 'required',
            'user_role' => 'required',
            'context' => 'required',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }
        $path = $openAiContext->image_url;
        if($request->file('image_url')) {
            $file = $request->file('image_url');
            $path = Storage::disk('public')->putFile('uploads/context/' . $id, $file);
        }
        
        $data['prompt'] = $request->prompt;
        $data['task1'] = $request->task1;
        $data['task2'] = $request->task2;
        $data['task3'] = $request->task3;
        $data['system_role'] = $request->system_role;
        $data['user_role'] = $request->user_role;
        $data['context'] = $request->context;
        $taskContent = [
            'task1' => $request->task1,
            'task2' => $request->task2,
            'task3' => $request->task3,
        ];
        $task_content = json_encode($taskContent);
        $tasks = json_decode($request->tasks);
        $data['tasks'] = $tasks;
        $data['user_prompt'] = $request->prompt;
        $response = Case3::autoBuildSystemFromOpenAI($data);
        $context_ai = $response['message'];
        $suggestionForNewChat = $response['suggestionForNewChat'];
        $greeting = Case3::generateGreetingFromOpenAI($request->prompt, $request->context, $request->system_role, $request->user_role);
        //gợi ý cho user lúc đầu vào:
        //todo 'level_ai_voice', 'file_path_ai_voice_greeting'
        $file_path_ai_voice_greeting = CommonContext::ttsWithLevel($greeting, $id, $openAiContext->level_ai_voice);
        $data['level_ai_voice'] = $request->level_ai_voice;
        $openAiContext->update([
            'prompt' => $request->prompt,
            'system_role' => $request->system_role,
            'user_role' => $request->user_role,
            'context' => $request->context,
            'task_content' => $task_content,
            'context_ai' => $context_ai,
            'suggestion_for_new_chat' => $suggestionForNewChat,
            'task1' => $request->task1,
            'task2' => $request->task2,
            'task3' => $request->task3,
            'status' => $request->status,
            'image_url' => $path,
            'name' => $request->name,
            'greeting' => $greeting,
            'level_ai_voice' => $request->level_ai_voice,
            'file_path_ai_voice_greeting' => $file_path_ai_voice_greeting,
            'tasks' => json_encode(['tasks' => $tasks]),
            'level' => json_encode($request->level)
        ]);

        // Gán lại các category nếu có
        if ($request->has('categories')) {
            $openAiContext->categories()->sync($request->categories);
        }
        
        return redirect()->route('open_ai_context.index')->with('success', 'Context đã được cập nhật thành công.');
    }

    public function destroy($id)
    {
        $openAiContext = OpenAiContext::findOrFail($id);
        $openAiContext->delete();
        
        return redirect()->route('open_ai_context.index')->with('success', 'Context đã được xóa thành công.');
    }
}
