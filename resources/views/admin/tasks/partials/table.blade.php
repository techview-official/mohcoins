@if($tasks->isEmpty())
    <div class="empty-state-box">
        <i class="fas fa-folder-open"></i>
        <p>No tasks found.</p>
    </div>
@else
    <table class="users-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Type</th>
                <th>Reward</th>
                <th>Completions</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($tasks as $task)
            <tr>
                <td>{{ $task->id }}</td>
                <td class="user-name">{{ $task->title }}</td>
                <td><span class="type-badge">{{ ucfirst($task->type ) }}</span></td>
                <td class="user-balance">$ {{ number_format($task->reward_amount, 2) }}</td>
                <td class="completions-cell">{{ $task->task_users_count ?? 0 }} / {!! $task->total_limit ?? '<span>&infin;</span>'!!}</td>
                <td>@if($task->status == 'active')
                    <span class="badge badge-active">Active</span>
                    @else
                    <span class="badge badge-banned">Inactive</span>
                    @endif
                </td>
                <td class="actions-cell">
                    <a href="{{ route('admin.tasks.show', $task) }}" class="action-link btn-view">View</a>
                    <a href="{{ route('admin.tasks.edit', $task) }}" class="action-link btn-edit">Edit</a>
                    
                    <form action="{{ route('admin.tasks.destroy', $task) }}" method="POST" onsubmit="return confirm('Delete this task?');"
                            style="display: inline;">
                        @csrf 
                        @method('DELETE')
                        <button type="submit" class="action-link btn-delete">Delete</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <div class="admin-pagination-wrapper">{{ $tasks->links() }}</div>
    @endif