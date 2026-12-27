<form method="post" action="{{ route('modules.knowledge.topics.store') }}">
    @csrf
    @include('knowledge::partials.request-key', ['newKey' => $topicKey])

    <label for="name">Tên chủ đề mới</label>
    <input id="name" name="name" value="{{ is_string(old('name')) ? old('name') : '' }}" maxlength="120" required>
    @error('name') <div class="error" role="alert">{{ $message }}</div> @enderror

    <label for="parent_id">Chủ đề cha</label>
    <select id="parent_id" name="parent_id">
        @if ($canCreateRoot ?? true)
            <option value="">(Không có)</option>
        @endif
        @foreach ($parents as $topic)
            <option value="{{ $topic['id'] }}" @selected(old('parent_id') == $topic['id'])>{{ $topic['name'] }}</option>
        @endforeach
    </select>
    @error('parent_id') <div class="error" role="alert">{{ $message }}</div> @enderror

    <button>Tạo chủ đề</button>
</form>
