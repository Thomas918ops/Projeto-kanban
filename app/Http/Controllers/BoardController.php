<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Board;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class BoardController extends Controller
{
    /**
     * GET /boards
     * Lista todos os boards com resumo (público)
     */
    public function index()
    {
        $boards = Board::select('id', 'title', 'description')->get();

        return response()->json($boards);
    }

    /**
     * GET /boards/{id}
     * Mostra detalhes completos do board, incluindo colunas e cards (público)
     */
    public function show($id)
    {
        $board = Board::with([
            'columns.cards' => function ($query) {
                $query->orderBy('position');
            }
        ])->find($id);

        if (!$board) {
            return response()->json([
                'message' => 'Board não encontrado',
                'code' => 'NOT_FOUND'
            ], 404);
        }

        return response()->json($board);
    }

    /**
     * POST /boards
     * Criar novo board (somente owner, autenticado)
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|min:1|max:80',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = Auth::user();

        $board = Board::create([
            'title' => $request->title,
            'description' => $request->description,
            'owner_id' => $user->id,
        ]);

        // Cria colunas padrão
        $defaultColumns = [
            ['name' => 'To Do', 'order' => 1, 'wip_limit' => 999],
            ['name' => 'Doing', 'order' => 2, 'wip_limit' => 999],
            ['name' => 'Done', 'order' => 3, 'wip_limit' => 999],
        ];

        foreach ($defaultColumns as $col) {
            $board->columns()->create($col);
        }

        return response()->json($board, 201);
    }

    /**
     * PATCH /boards/{id}
     * Atualizar board (somente owner, autenticado)
     */
    public function update(Request $request, $id)
    {
        $board = Board::find($id);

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
            'title' => 'sometimes|required|string|min:1|max:80',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors()
            ], 422);
        }

        if ($request->has('title')) {
            $board->title = $request->title;
        }

        if ($request->has('description')) {
            $board->description = $request->description;
        }

        $board->save();

        return response()->json($board);
    }

    /**
     * DELETE /boards/{id}
     * Deletar board (somente owner, autenticado)
     */
    public function destroy($id)
    {
        $board = Board::find($id);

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

        $board->delete();

        return response()->json([
            'message' => 'Board deletado com sucesso'
        ]);
    }
}
