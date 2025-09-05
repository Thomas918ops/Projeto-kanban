<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Column;
use App\Models\Board;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class ColumnController extends Controller
{
    /**
     * POST /boards/{id}/columns
     * Adicionar coluna a um board (owner only)
     */
    public function store(Request $request, $boardId)
    {
        $board = Board::find($boardId);

        if (!$board) {
            return response()->json([
                'message' => 'Board não encontrado',
                'code' => 'NOT_FOUND'
            ], 404);
        }

        $user = Auth::user();
        if ($board->owner_id !== $user->id) {
            return response()->json([
                'message' => 'Ação restrita ao owner',
                'code' => 'FORBIDDEN'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|min:1|max:40',
            'order' => 'required|integer|min:0',
            'wip_limit' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors()
            ], 422);
        }

        // Criar coluna
        $column = $board->columns()->create([
            'name' => $request->name,
            'order' => $request->order,
            'wip_limit' => $request->wip_limit,
        ]);

        return response()->json($column, 201);
    }

    /**
     * PATCH /columns/{id}
     * Editar coluna/WIP (owner only)
     */
    public function update(Request $request, $id)
    {
        $column = Column::find($id);

        if (!$column) {
            return response()->json([
                'message' => 'Coluna não encontrada',
                'code' => 'NOT_FOUND'
            ], 404);
        }

        $board = $column->board;
        $user = Auth::user();

        if ($board->owner_id !== $user->id) {
            return response()->json([
                'message' => 'Ação restrita ao owner',
                'code' => 'FORBIDDEN'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|min:1|max:40',
            'order' => 'sometimes|required|integer|min:0',
            'wip_limit' => 'sometimes|required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors()
            ], 422);
        }

        if ($request->has('name')) {
            $column->name = $request->name;
        }

        if ($request->has('order')) {
            $column->order = $request->order;
        }

        if ($request->has('wip_limit')) {
            $newLimit = $request->wip_limit;
            // Validar se o novo WIP não é menor que o número atual de cards
            $currentCardsCount = $column->cards()->count();
            if ($newLimit < $currentCardsCount) {
                return response()->json([
                    'message' => 'WIP_LIMIT_REACHED: limite menor que quantidade atual de cards',
                    'code' => 'WIP_LIMIT_REACHED',
                ], 422);
            }
            $column->wip_limit = $newLimit;
        }

        $column->save();

        return response()->json($column);
    }

    /**
     * DELETE /columns/{id}
     * Deletar coluna (owner only)
     */
    public function destroy($id)
    {
        $column = Column::find($id);

        if (!$column) {
            return response()->json([
                'message' => 'Coluna não encontrada',
                'code' => 'NOT_FOUND'
            ], 404);
        }

        $board = $column->board;
        $user = Auth::user();

        if ($board->owner_id !== $user->id) {
            return response()->json([
                'message' => 'Ação restrita ao owner',
                'code' => 'FORBIDDEN'
            ], 403);
        }

        $column->delete();

        return response()->json([
            'message' => 'Coluna deletada com sucesso'
        ]);
    }
}
