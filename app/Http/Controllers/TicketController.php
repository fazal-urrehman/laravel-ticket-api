<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class TicketController {
    private function owned(Request $r, int $ticket) { return $r->user()->tickets()->findOrFail($ticket); }
    public function index(Request $r) {
        $f = $r->validate(['status'=>['sometimes',Rule::in(['open','in_progress','closed'])],'priority'=>['sometimes',Rule::in(['low','normal','high'])],'per_page'=>'sometimes|integer|min:1|max:50','page'=>'sometimes|integer|min:1']);
        $q = $r->user()->tickets();
        foreach (['status','priority'] as $key) if (isset($f[$key])) $q->where($key,$f[$key]);
        return $q->orderByDesc('id')->paginate($f['per_page'] ?? 15)->withQueryString();
    }
    public function store(Request $r) {
        $data = $r->validate(['subject'=>'required|string|max:160','description'=>'required|string|max:5000','priority'=>['sometimes',Rule::in(['low','normal','high'])]]);
        $ticket = $r->user()->tickets()->create($data);
        return response()->json(['data'=>$ticket->refresh()],201);
    }
    public function show(Request $r,int $ticket) { return ['data'=>$this->owned($r,$ticket)]; }
    public function update(Request $r,int $ticket) {
        $item = $this->owned($r,$ticket);
        $data = $r->validate(['subject'=>'sometimes|required|string|max:160','description'=>'sometimes|required|string|max:5000','priority'=>['sometimes',Rule::in(['low','normal','high'])],'status'=>['sometimes',Rule::in(['open','in_progress','closed'])]]);
        $item->update($data); return ['data'=>$item->refresh()];
    }
    public function destroy(Request $r,int $ticket) { $this->owned($r,$ticket)->delete(); return response()->noContent(); }
}
