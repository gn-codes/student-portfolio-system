<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Shared list/create/edit/delete behaviour. Subclasses describe their fields.
 * query() must already be limited to the records the current user may touch.
 */
abstract class CrudController extends Controller
{
    protected string $title;

    protected string $route;

    abstract protected function query();

    /** @return array<string, array{label: string, type: string, rules: array|string, options?: array, help?: string}> */
    abstract protected function fields(?Model $item): array;

    /** @return array<string, \Closure> */
    abstract protected function columns(): array;

    protected function saved(Model $item, string $event): void {}

    /** Return a message to block deletion. */
    protected function blockDelete(Model $item): ?string
    {
        return null;
    }

    public function index()
    {
        return view('crud.index', [
            'title' => $this->title,
            'route' => $this->route,
            'columns' => $this->columns(),
            'items' => $this->query()->latest('id')->paginate(15),
        ]);
    }

    public function create()
    {
        return $this->form(null);
    }

    public function edit(string $id)
    {
        return $this->form($this->find($id));
    }

    public function store(Request $request)
    {
        $item = $this->query()->make();
        $this->save($request, $item, 'created');

        return redirect()->route($this->route.'.index')->with('status', 'Saved.');
    }

    public function update(Request $request, string $id)
    {
        $this->save($request, $this->find($id), 'updated');

        return redirect()->route($this->route.'.index')->with('status', 'Changes saved.');
    }

    public function destroy(string $id)
    {
        $item = $this->find($id);

        if ($message = $this->blockDelete($item)) {
            return back()->withErrors($message);
        }

        $file = $item->file_path ?? null;
        $item->delete();
        if ($file) {
            Storage::disk('local')->delete($file);
        }
        $this->saved($item, 'deleted');

        return redirect()->route($this->route.'.index')->with('status', 'Deleted.');
    }

    protected function find(string $id): Model
    {
        return $this->query()->findOrFail($id);
    }

    protected function form(?Model $item)
    {
        return view('crud.form', [
            'title' => ($item ? 'Edit: ' : 'Add: ').$this->title,
            'route' => $this->route,
            'item' => $item,
            'fields' => $this->fields($item),
        ]);
    }

    protected function save(Request $request, Model $item, string $event): void
    {
        $fields = $this->fields($item->exists ? $item : null);
        $rules = [];
        foreach ($fields as $name => $field) {
            $rules[$name] = $field['rules'];
            if ($field['type'] === 'multi') {
                $rules[$name.'.*'] = $field['each'];
            }
        }
        $data = $request->validate($rules);
        $oldFile = null;
        $multi = [];

        foreach ($fields as $name => $field) {
            if ($field['type'] === 'file') {
                unset($data[$name]);
                if ($request->hasFile($name)) {
                    $oldFile = $item->file_path;
                    $data['file_path'] = $request->file($name)->store('uploads/'.$request->user()->id, 'local');
                    $data['file_name'] = mb_substr($request->file($name)->getClientOriginalName(), -150);
                }
            }
            if ($field['type'] === 'multi') {
                $multi[$name] = $data[$name] ?? [];
                unset($data[$name]);
            }
        }

        $item->fill($data)->save();

        foreach ($multi as $relation => $ids) {
            $item->{$relation}()->sync($ids);
        }
        if ($oldFile) {
            Storage::disk('local')->delete($oldFile);
        }
        $this->saved($item, $event);
    }
}
