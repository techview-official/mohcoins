<?php  
  
namespace App\Http\Controllers\Admin;  
  
use App\Http\Controllers\Controller;  
use App\Models\Task;  
use App\Models\TaskUser;  
use Illuminate\Http\Request;  
  
class AdminTaskController extends Controller  
{  
    public function index(Request $request) {  
        $tasks = Task::query()  
            ->when($request->filled('search'), function ($q) use ($request){  
                $q->where('title', 'like', '%' . $request->search . '%');  
            })  
            ->when($request->filled('type'), function ($q) use ($request) {  
                $q->where('type', $request->type);  
            })  
            ->when($request->filled('status'), function($q) use ($request) {  
                $q->where('status', $request->status);  
            })  
            ->withCount('taskUsers')  
            ->latest()  
            ->paginate(20)  
            ->withQueryString();  
  
        if($request->ajax() || $request->expectsJson()){  
            return response()->json([  
                'html' => view('admin.tasks.partials.table', compact('tasks'))->render(),  
            ]);  
        }  
        return view('admin.tasks.index', compact('tasks'));  
    }  
    public function show(Task $task) {  
        $task->load(['taskUsers.user']);  
        $submissions = $task->taskUsers()  
            ->with('user')  
            ->latest()  
            ->paginate(20);  
        return view('admin.tasks.show', compact('task', 'submissions'));  
    }  
    public function edit(Task $task) {  
        return view('admin.tasks.edit', compact('task'));  
    }  
    public function update(Request $request, Task $task) {  
        $validated = $request->validate([  
            'title'                         => 'required|string|max:255',  
            'description'                   => 'nullable|string|max:2000',  
            'type'                          => 'required|string|in:video,click,offerwall,survey',  
            'link'                          => 'required|string|max:500',  
            'reward_amount'                 => 'required|numeric|min:0.01',  
            'max_per_user'                  => 'required|integer|min:1',  
            'daily_limit'                   => 'nullable|integer|min:1',  
            'total_limit'                   => 'nullable|integer|min:1',  
            'min_watch_seconds'             => 'required|integer|min:0',  
            'requires_proof'                => 'boolean',  
            'proof_guide'                   => 'nullable|string|max:1000',  
            'status'                        => 'required|in:active,inactive',  
        ]);  
        $task->update($validated);  
        return redirect()->route('admin.tasks.index')->with('success', 'Task updated successfully.');  
    }  
    public function destroy(Task $task) {  
        $task->delete();  
        return redirect()->route('admin.tasks.index')->with('success', 'Task deleted.');  
    }  
}  