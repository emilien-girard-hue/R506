<?php

namespace App\Http\Controllers;


use App\Jobs\ExporterContenusCsv;
use App\Http\Requests\StoreContenuRequest;
use App\Http\Resources\ContenuResource;
use App\Models\Categorie;
use App\Models\Contenu;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ContenuController extends Controller
{
    use AuthorizesRequests;
    //                                  CODE DU TP2

    // private array $contenus = [
    //     ['id'=> 1, 'titre'=> 'Introduction au montage video', 'categorie'=> 'video'],
    //     ['id'=> 2, 'titre'=> 'Recette de cuisine filmee', 'categorie'=> 'video'],
    //     ['id'=> 3, 'titre'=> 'Portrait en noir et blanc', 'categorie'=> 'image'],
    //     ['id'=> 4, 'titre'=> 'Interview d un artiste', 'categorie'=> 'article'],
    // ];
    // public function index(Request $request)
    // {
    //     $categorie = $request->query('categorie');
    //     if ($categorie) {
    //         $resultats = array_values(array_filter(
    //             $this->contenus,
    //             fn($contenu) => $contenu['categorie'] === $categorie
    //         ));
    //         return response()->json(['data'=> $resultats], 200);
    //     }
    //     return response()->json(['data'=> $this->contenus], 200);
    // }


    // public function show($id)
    // {
    //     foreach ($this->contenus as $contenu) {
    //         if ($contenu['id'] == $id) {
    //             return response()->json(['data'=> $contenu], 200);
    //         }
    //     }
    //     return response()->json(['message'=> 'Contenu introuvable.'], 404);
    // }

    // // public function store(Request $request)
    // // {
    // //     $donneesValidees = $request->validate([
    // //         'titre'=> 'required | string | max :255',
    // //         'categorie'=> 'required | string',
    // //         'description'=> 'nullable | string',
    // //     ]);
    // //     $nouveauContenu = array_merge(['id'=> 99], $donneesValidees);
    // //     return response()->json(['data'=> $nouveauContenu], 201);
    // // }


    // public function store(StoreContenuRequest $request)
    // {
    //     $donneesValidees = $request->validated();
    //     $nouveauContenu = array_merge(['id'=> 99], $donneesValidees);
    //     return response()->json(['data'=> $nouveauContenu], 201);
    // }


    //                                  CODE DE L'EXO

    // private array $contenus = [
    //     ['id'=> 1, 'nom'=> 'Jamel', 'email'=> 'jadorelesfraises@gmail.com', 'bio' => ''],
    //     ['id'=> 2, 'nom'=> 'Moi', 'email'=> 'admin@admin.com'],
    //     ['id'=> 3, 'nom'=> 'Molière', 'email'=> 'lepoumon@orange.fr', 'bio'=> ''],
    // ];

    // public function index()
    // {
    //     // $nom = $request->query('nom');
    //     // if ($nom) {
    //     //     $resultats = array_values(array_filter(
    //     //         $this->contenus,
    //     //         fn($contenu) => $contenu['nom'] === $nom
    //     //     ));
    //     //     return response()->json(['data'=> $resultats], 200);
    //     // }
    //     return response()->json(['data'=> $this->contenus], 200);
    // }

    // public function show($id)
    // {
    //     foreach ($this->contenus as $contenu) {
    //         if ($contenu['id'] == $id) {
    //             return response()->json(['data'=> $contenu], 200);
    //         }
    //     }
    //     return response()->json(['message'=> 'Contenu introuvable.'], 404);
    // }

    // public function store(StoreContenuRequest $request)
    // {
    //     $donneesValidees = $request->validated();
    //     $nouveauContenu = array_merge(['id'=> 99], $donneesValidees);
    //     return response()->json(['data'=> $nouveauContenu], 201);
    // }



    //                                      Code TD 3
    // public function index(Request $request)
    // {
    //     $categorie = $request->query('categorie');
    //     $contenus = $categorie
    //         ? Contenu::where('categorie', $categorie)->get()
    //         : Contenu::all();
    //     return response()->json(['data' => $contenus], 200);
    // }

    // public function show($id)
    // {
    //     $contenu = Contenu::find($id);
    //     if (!$contenu) {
    //         return response()->json(
    //             ['message' => 'Contenu introuvable .'],
    //             404
    //         );
    //     }
    //     return response()->json(['data' => $contenu], 200);
    // }

    // public function store(StoreContenuRequest $request)
    // {
    //     $contenu = Contenu::create($request->validated());
    //     return response()->json(['data' => $contenu], 201);
    // }


    // public function update(StoreContenuRequest $request, $id)
    // {
    //     $contenu = Contenu::find($id);
    //     if (!$contenu) {
    //         return response()->json(
    //             ['message' => 'Contenu introuvable .'],
    //             404
    //         );
    //     }
    //     $contenu->update($request->validated());
    //     return response()->json(['data' => $contenu], 200);
    // }

    public function destroy($id)
    {
        $contenu = Contenu::find($id);
        if (!$contenu) {
            return response()->json(
                ['message' => 'Contenu introuvable .'],
                404
            );
        }
        $this->authorize("delete", $contenu);
        $contenu->delete();
        return response()->json(null, 204);
    }


    public function index(Request $request)
    {
        $requete = Contenu::with(['auteur', 'categories']);
        if ($categorie = $request->query('categorie')) {
            $requete->where('categorie', $categorie);
        }
        $colonnesTriables = ['titre', 'categorie', 'created_at'];
        $tri = in_array($request->query('tri'), $colonnesTriables)
            ? $request->query('tri')
            : 'titre';
        $ordre = $request->query('ordre') === 'desc' ? 'desc' : 'asc';
        $requete->orderBy($tri, $ordre);
        return ContenuResource::collection($requete->paginate(15));
    }


    public function show($id)
    {
        $contenu = Contenu::with(['auteur', 'categories'])->find($id);
        if (!$contenu) {
            return response()->json(
                ['message' => 'Contenu introuvable .'],
                404
            );
        }
        return new ContenuResource($contenu);
    }

    public function store(Request $request)
    {
        $donnees = $request->validate(["nom" => "required|string|max:255"]);
        $categorie = Categorie::create($donnees);
        Cache::forget("categories.liste");
        return response()->json(["data" => $categorie], 201);
    }

    public function rechercheVulnerable(Request $request)
    {
        $q = $request->query('q');
        $resultats = DB::select("SELECT * FROM contenus WHERE titre LIKE '%$q%'");
        return response()->json(['data' => $resultats], 200);
    }

    public function update(StoreContenuRequest $request, $id)
    {
        $contenu = Contenu::find($id);

        if (!$contenu) {
            return response()->json(['message' => 'Contenu introuvable.'], 404);
        }

        $this->authorize('update', $contenu);

        $contenu->update($request->validated());

        return response()->json(['data' => $contenu], 200);
    }

    public function export()
    {
        ExporterContenusCsv::dispatch();
        return response()->json(['message' => 'Export en cours...'], 202);
    }

    public function getExport()
    {
        $chemin = 'exports/contenus.csv';

        if (Storage::disk('local')->exists($chemin)) {
            return response()->download(Storage::disk("local")->path($chemin));
        }

        return response()->json(['message' => 'Export pas encore disponible...'], 404);
    }
}
