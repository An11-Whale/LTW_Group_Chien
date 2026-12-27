<aside class="card side">
        <h3>Chủ đề</h3>
        @php($names = array_column($parents, 'name', 'id'))
        <ul>
            @forelse ($parents as $topic)
                <li>{{ $topic['name'] }}
                    @if ($topic['parent_id'])
                        <small>(thuộc {{ $names[$topic['parent_id']] ?? '' }})</small>
                    @endif
                </li>
            @empty
                <li>Chưa có chủ đề khả dụng.</li>
            @endforelse
        </ul>
        @if ($canCreateTopic)
            @include('knowledge::topics.form')
        @endif
    </aside>
