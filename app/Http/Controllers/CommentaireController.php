<?php

namespace App\Http\Controllers;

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

    public function store(StoreCommentaireRequest $request, int $id)
    {
        $contenu = Contenu::find($id);

        if (!$contenu) {
            return response()->json(['message' => 'Contenu introuvable.'], 404);
        }

        $donnees = $request->validated();

        $commentaire = new Commentaire();
        $commentaire->texte = $donnees['texte'];
        $commentaire->contenu_id = $contenu->id;
        $commentaire->user_id = $request->user()->id;
        $commentaire->nom_auteur = $request->user()->name;
        $commentaire->save();

        $utilisateurAuteur = $contenu->auteur?->user;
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
