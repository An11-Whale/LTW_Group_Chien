<?php

namespace App\Training;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;

/** HTTP adapter: validate request → service → redirect; không chứa domain calculation. */
final class Controller
{
    public function __construct(private Registry $registry, private Drafts $drafts) {}

    private function module(Request $request): string
    {
        // Không dùng $request->input('module'): client không được chọn namespace/ACL.
        return $request->route('example_module');
    }

    private function prefix(Request $request): string
    {
        return 'modules.'.strtolower($this->module($request)).'.examples.';
    }

    public function index(Request $request)
    {
        $module = $this->module($request);
        return view('training.index', ['module' => $module, 'metadata' => $this->registry->metadata($module),
            'workflow' => $this->registry->workflow($module), 'prefix' => $this->prefix($request),
            'key' => (string)Str::uuid(),
            'records' => Record::where('module', $module)->where('owner_id', $request->user()->id)
                ->latest()->paginate(12)]);
    }

    private function input(Request $request): array
    {
        $values = $request->validate(['title' => ['required', 'string', 'max:120'],
            'payload' => ['required', 'string', 'max:50000']]);
        try { $payload = json_decode($values['payload'], true, 20, JSON_THROW_ON_ERROR); }
        catch (JsonException $e) { throw ValidationException::withMessages(['payload' => 'JSON không hợp lệ hoặc lồng quá sâu.']); }
        if (!is_array($payload) || array_is_list($payload)) {
            throw ValidationException::withMessages(['payload' => 'Dữ liệu phải là một JSON object có các trường trong mẫu.']);
        }
        return [$values['title'], $payload];
    }

    public function store(Request $request)
    {
        $key = $request->validate(['idempotency_key' => ['required', 'uuid']])['idempotency_key'];
        [$title, $payload] = $this->input($request);
        $record = $this->drafts->create($request->user(), $this->module($request), $title, $payload, $key);
        return redirect()->route($this->prefix($request).'show', $record->id)->with('status', 'Đã lưu bản nháp thực hành.');
    }

    public function show(Request $request, string $record)
    {
        $owned = $this->drafts->owned($request->user(), $this->module($request), $record);
        return view('training.show', ['module' => $this->module($request),
            'metadata' => $this->registry->metadata($this->module($request)),
            'workflow' => $this->registry->workflow($this->module($request)),
            'prefix' => $this->prefix($request), 'record' => $owned, 'key' => (string)Str::uuid(),
            'runs' => $owned->runs()->latest()->limit(20)->get(),
            'revisions' => $owned->revisions()->orderByDesc('revision')->limit(30)->get(),
            'audits' => $owned->audits()->orderByDesc('id')->limit(30)->get()]);
    }

    public function revision(Request $request, string $record, string $revision)
    {
        $owned = $this->drafts->owned($request->user(), $this->module($request), $record);
        // Scope qua parent đã authorize, không query Revision::find(ID) toàn hệ thống.
        $snapshot = $owned->revisions()->where('revision', $revision)->firstOrFail();
        return view('training.revision', ['module' => $this->module($request),
            'metadata' => $this->registry->metadata($this->module($request)),
            'workflow' => $this->registry->workflow($this->module($request)),
            'prefix' => $this->prefix($request), 'record' => $owned, 'snapshot' => $snapshot]);
    }

    public function update(Request $request, string $record)
    {
        // Authorize TRƯỚC parse/validate để không làm lộ schema qua ID người khác.
        $this->drafts->owned($request->user(), $this->module($request), $record);
        $revision = (int)$request->validate(['revision' => ['required', 'integer', 'min:1']])['revision'];
        [$title, $payload] = $this->input($request);
        $this->drafts->update($request->user(), $this->module($request), $record, $revision, $title, $payload);
        return redirect()->route($this->prefix($request).'show', $record)->with('status', 'Đã lưu. Kiểm tra cũ không được áp vào revision mới.');
    }

    public function check(Request $request, string $record)
    {
        $this->drafts->owned($request->user(), $this->module($request), $record);
        $values = $request->validate(['revision' => ['required', 'integer', 'min:1'],
            'idempotency_key' => ['required', 'uuid']]);
        $this->drafts->enqueue($request->user(), $this->module($request), $record,
            (int)$values['revision'], $values['idempotency_key']);
        return redirect()->route($this->prefix($request).'show', $record)->with('status', 'Đã tiếp nhận kiểm tra nền. Kết quả có trạng thái riêng.');
    }

    public function status(Request $request, string $record, string $run)
    {
        $owned = $this->drafts->owned($request->user(), $this->module($request), $record);
        $job = $owned->runs()->findOrFail($run);
        // Dùng allowlist response, không serialize toàn Model (token/hash/internal fields).
        return response()->json(['id' => $job->id, 'revision' => $job->revision,
            'current_revision' => $owned->revision, 'status' => $job->status,
            'error_code' => $job->error_code, 'result' => $job->result]);
    }

    public function guide(Request $request, string $document)
    {
        $module = $this->module($request);
        $paths = ['examples' => "Modules/{$module}/Examples/README.md",
            'requirements' => "Modules/{$module}/REQUIREMENTS.md",
            'technical' => 'CUSTOMIZATION_GUIDE.md', 'ai' => 'AI_REQUIREMENTS_STANDARD.md'];
        abort_unless(isset($paths[$document]) && is_file(base_path($paths[$document])), 404);
        // Static allowlist, không cho nhập path và không render raw HTML trong Markdown.
        return response(file_get_contents(base_path($paths[$document])), 200,
            ['Content-Type' => 'text/plain; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']);
    }
}
