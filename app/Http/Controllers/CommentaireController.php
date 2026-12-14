<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\Commentaire;
use App\Models\Contenu;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Http\Requests\StoreCommentaireRequest;
use App\Http\Resources\CommentaireResource;
use App\Notifications\NouveauCommentaire;

class CommentaireController extends Controller
{
    use AuthorizesRequests;

    public function index($id)
    {
        $contenu = Contenu::find($id);

        if (!$contenu) {
            return response()->json(['message' => 'Contenu introuvable.'], 404);
        }

        $commentaires = Commentaire::where('contenu_id', $id);
        return CommentaireResource::collection($commentaires->paginate(15));
    }

    public function store(Request $request, int $id): JsonResponse
    {
        $contenu = Contenu::find($id);

        if (!$contenu) {
            return response()->json(['message' => 'Contenu introuvable.'], 404);
        }

        $validated = $request->validate([
            'texte' => ['required', 'string'],
        ]);

        $commentaire = new Commentaire();
        $commentaire->texte = $validated['texte'];
        $commentaire->nom_auteur = $request->user()->name;
        $commentaire->contenu_id = $contenu->id;
        $commentaire->user_id = $request->user()->id;
        $commentaire->save();

        // NotifierNouveauCommentaire::dispatch($commentaire);

        $utilisateurAuteur = $commentaire->contenu->auteur->user;

        if ($utilisateurAuteur) {
            $utilisateurAuteur->notify(new NouveauCommentaire($commentaire));
        }

        return response()->json(['data' => $commentaire], 201);
    }

    public function destroy(Contenu $contenu, Commentaire $commentaire)
    {
        $commentaire->delete();
        return response()->json(['message' => 'Suppression du commentaire réussie.'], 200);
    }
}
