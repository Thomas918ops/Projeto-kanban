<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Card;
use App\Models\Board;
use App\Models\Column;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class CardController extends Controller
{
    /**
     * POST /boards/{id}/cards
     * Criar card em um board (qualquer usuário logado)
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

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|min:1|max:120',
            'description' => 'nullable|string',
            'column_id' => 'required|integer|exists:columns,id',
            'position' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors()
            ], 422);
        }

        $column = Column::find($request->column_id);
        if (!$column || $column->board_id != $board->id) {
            return response()->json([
                'message' => 'Coluna inválida para o board',
                'code' => 'INVALID_COLUMN'
            ], 422);
        }

        // Verificar WIP limit
        $cardsCount = $column->cards()->count();
        if ($cardsCount >= $column->wip_limit) {
            return response()->json([
                'message' => 'WIP_LIMIT_REACHED',
                'code' => 'WIP_LIMIT_REACHED'
            ], 422);
        }

        $user = Auth::user();

        // Definir posição se não enviado, coloca no fim da lista
        $position = $request->input('position', $cardsCount);

        // Ajustar posições dos cards já existentes se for inserir no meio
        $column->cards()->where('position', '>=', $position)->increment('position');

        $card = Card::create([
            'board_id' => $board->id,
            'column_id' => $column->id,
            'title' => $request->title,
            'description' => $request->description,
            'position' => $position,
            'created_by' => $user->id,
        ]);

        return response()->json($card, 201);
    }

    /**
     * PATCH /cards/{id}
     * Editar ou mover card
     */
    public function update(Request $request, $id)
    {
        $card = Card::find($id);
        if (!$card) {
            return response()->json([
                'message' => 'Card não encontrado',
                'code' => 'NOT_FOUND'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|required|string|min:1|max:120',
            'description' => 'sometimes|nullable|string',
            'column_id' => 'sometimes|required|integer|exists:columns,id',
            'position' => 'sometimes|required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors()
            ], 422);
        }

        // Atualizar título e descrição se enviados
        if ($request->has('title')) {
            $card->title = $request->title;
        }
        if ($request->has('description')) {
            $card->description = $request->description;
        }

        // Se for mover para outra coluna ou mudar posição
        if ($request->has('column_id') || $request->has('position')) {
            $newColumnId = $request->input('column_id', $card->column_id);
            $newPosition = $request->input('position', $card->position);

            $newColumn = Column::find($newColumnId);
            if (!$newColumn) {
                return response()->json([
                    'message' => 'Coluna inválida',
                    'code' => 'INVALID_COLUMN'
                ], 422);
            }

            // Verificar WIP limit só se mudou de coluna
            if ($newColumnId != $card->column_id) {
                $cardsCount = $newColumn->cards()->count();
                if ($cardsCount >= $newColumn->wip_limit) {
                    return response()->json([
                        'message' => 'WIP_LIMIT_REACHED',
                        'code' => 'WIP_LIMIT_REACHED'
                    ], 422);
                }
            }

            // Ajustar posições dos cards na coluna antiga
            $oldColumn = $card->column;
            if ($newColumnId != $card->column_id) {
                // Remove posição do card da coluna antiga e decrementa posições maiores que a dele
                $oldColumn->cards()->where('position', '>', $card->position)->decrement('position');
            }

            // Ajustar posições dos cards na nova coluna para abrir espaço
            $newColumn->cards()->where('position', '>=', $newPosition)->increment('position');

            $card->column_id = $newColumnId;
            $card->position = $newPosition;
        }

        $card->save();

        return response()->json($card);
    }

    /**
     * DELETE /cards/{id}
     * Deletar card
     */
    public function destroy($id)
    {
        $card = Card::find($id);
        if (!$card) {
            return response()->json([
                'message' => 'Card não encontrado',
                'code' => 'NOT_FOUND'
            ], 404);
        }

        $column = $card->column;

        // Decrementar posições dos cards que estão depois do removido
        $column->cards()->where('position', '>', $card->position)->decrement('position');

        $card->delete();

        return response()->json([
            'message' => 'Card deletado com sucesso'
        ]);
    }
}
