<?php
require_once 'config/database.php';
require_once 'models/salle.php';
require_once 'views/sidebar.html';


$salleObj = new salle($pdo);
$salle_edit   = null;
$message      = '';
$type_message = '';

if(isset($_GET['supprimer'])){
    $s = $salleObj->trouversalleParId((int)$_GET['supprimer']);
    if ($s) {
        try {
            $s->supprimersalle();
            $message      = "Salle supprimée avec succès.";
            $type_message = "success";
        } catch (RuntimeException $e) {
            $message      = $e->getMessage();
            $type_message = "danger";
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = (int)($_POST['id_salle'] ?? 0);
    $batiment = trim($_POST['batiment'] ?? '');
    $numero_salle = trim($_POST['numero_salle'] ?? '');

    if ($id === 0) {
        $s = new salle($pdo);
        $s->setNumero_salle($numero_salle); 
        $s->setBatiment($batiment);
        $s->ajouterSalle();
        $message      = "Salle ajoutée avec succès.";
        $type_message = "success";
    } else {
        $s = $salleObj->trouversalleParId($id);
        if ($s) {
            $s->setNumero_salle($numero_salle);
            $s->setBatiment($batiment);
            $s->modifiersalle();
            $message      = "Salle modifiée avec succès.";
            $type_message = "success";
        }
    }
}
if (isset($_GET['modifier'])) {
    $salle_edit = $salleObj->trouversalleParId((int)$_GET['modifier']);
}
$disponibles  = [];
$dispo_search = false;
if (isset($_GET['check_dispo'])) {
    $dispo_search = true;
    $date         = $_GET['date']        ?? '';
    $heure_debut  = $_GET['heure_debut'] ?? '';
    $heure_fin    = $_GET['heure_fin']   ?? '';
    if ($date && $heure_debut && $heure_fin) {
        $disponibles = $salleObj->sallesDisponibles($date, $heure_debut, $heure_fin);
    }
}
$motCle = trim($_GET['q'] ?? '');
if ($motCle !== '') {
    $salles = $salleObj->rechercher($motCle);
} else {
    $salles = $salleObj->listersalles();
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salles</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">

    <style>
        
        .main {
            margin-left: 240px;
            padding: 32px 36px;
            background-color: #f0f8ff;
            
        }
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        .page-title {
            font-size: 3rem;
            font-weight: 600;
            color: #23242c;
            font-family: 'Syne', sans-serif;
        }
        .page-title span {
            color: #375e69;
        }
        .stat-card {
            height: 90px;
            flex: 1;
            background-color: #fff;
            border-radius: var(--radius);
            padding: 20px 22px;
            border: 1px solid var(--border);
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 16px;
            transition: transform .2s, box-shadow .2s;
            margin : 20px;
        }
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .stat-label , .stat-val {
            font-family: 'DM Sans', sans-serif;
        }
        .stat-icon {
            width: 50px; height: 50px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem;
            flex-shrink: 0;
        }
        .card-custom {
            background: white;
            border-radius: 5%;
            border: 1px solid var(--border);
            overflow: hidden;
            
        }
        .card-head {
            padding: 18px 22px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .card-head-title {
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: 1rem;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .card-head-title i { color: var(--accent); }
        .card-body-custom { padding: 22px; }
        .form-label-custom {
            font-size: 0.82rem;
            font-weight: 500;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: .05em;
            margin-bottom: 6px;
            display: block;
        }
        .form-control-custom {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.92rem;
            color: var(--text);
            background: var(--surface2);
            transition: border-color .2s, box-shadow .2s;
            outline: none;
            background-color:#fff;
            box-shadow: 0 0 0 3px rgba(99,102,241,.12);

        }
        .form-control-custom:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(99,102,241,.12);
            background: #ffffff;
        }
        .btn-icon {
            width: 34px; height: 34px;
            border-radius: 8px;
            border: 1.5px solid var(--border);
            background: transparent;
            display: inline-flex; align-items: center; justify-content: center;
            cursor: pointer;
            transition: all .2s;
            text-decoration: none;
            font-size: 0.85rem;
        }
        .btn-icon:hover { transform: scale(1.1); }
        .btn-icon.edit  { color: var(--accent); }
        .btn-icon.edit:hover  { border-color: var(--accent); background: #eef2ff; }
        .btn-icon.del   { color: var(--danger); }
        .btn-icon.del:hover   { border-color: var(--danger); background: #fef2f2; }
        .table-custom { width: 100%; border-collapse: collapse; }
        .table-custom thead th {
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: var(--muted);
            padding: 12px 16px;
            border-bottom: 2px solid var(--border);
            background: var(--surface2);
        }
        .table-custom tbody td {
            
            padding: 14px 16px;
            border-bottom: 1px solid var(--border);
            font-size: 0.9rem;
            vertical-align: middle;
        }
        .table-custom tbody tr:last-child td { border-bottom: none; }
        .table-custom tbody tr { transition: background .15s; }
        .table-custom tbody tr:hover { background: #f8f9ff; }
        .btn-primary-custom {
            
            width: 100%;
            padding: 11px;
            background: var(--accent);
            background-color: #375e69;
            color : #fff;
            border: none;
            border-radius: 10px;
            font-family: 'Syne', sans-serif;
            font-weight: 600;
            font-size: 0.92rem;
            cursor: pointer;
            transition: background .2s, transform .15s;
        }
        .btn-primary-custom:hover { background: #4f46e5; transform: translateY(-1px); }
        .btn-secondary-custom {
            background-color: #375e69;
            width: 100%;
            padding: 10px;
            background: transparent;
            color: var(--muted);
            border: 1.5px solid var(--border);
            border-radius: 10px;
            font-family: 'DM Sans', sans-serif;
            font-weight: 500;
            font-size: 0.88rem;
            cursor: pointer;
            margin-top: 8px;
            transition: all .2s;
        }
        .btn-secondary-custom:hover { border-color: var(--accent); color: var(--accent); }
        .search-wrap {
            position: relative;
            margin-bottom: 18px;
        }
        .search-wrap i {
            position: absolute; left: 13px; top: 50%;
            transform: translateY(-50%);
            color: var(--muted); font-size: 1rem;
        }
        .search-input {
            width: 100%;
            padding: 10px 14px 10px 38px;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.9rem;
            background: var(--surface2);
            outline: none;
            transition: border-color .2s;
        }
        .search-input:focus { border-color: var(--accent); background: #fff; }

        /* ── ALERT ── */
        .alert-custom {
            padding: 13px 18px;
            border-radius: 10px;
            font-size: 0.9rem;
            display: flex; align-items: center; gap: 10px;
            margin-bottom: 20px;
            animation: fadeIn .3s ease;
        }
        .alert-success { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-danger  { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }

        /* ── DISPO SECTION ── */
        .dispo-card {
            background: linear-gradient(135deg, #eef2ff 0%, #f0fdf4 100%);
            border: 1.5px solid #f5f7ff;
            border-radius: var(--radius);
            padding: 22px;
            margin-bottom: 24px;
        }
        .dispo-title {
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: 0.95rem;
            color: var(--primary);
            margin-bottom: 14px;
            display: flex; align-items: center; gap: 8px;
        }
        .dispo-grid { display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: 10px; align-items: end; }
        .dispo-result {
            margin-top: 16px;
            display: flex; flex-wrap: wrap; gap: 8px;
        }

        /* ── EMPTY STATE ── */
        .empty-state {
            text-align: center; padding: 50px 20px;
            color: var(--muted);
        }
        .empty-state i { font-size: 3rem; display: block; margin-bottom: 12px; opacity: .4; }
        .empty-state p { font-size: 0.9rem; }    
              
        
        .badge-salle {
            display: inline-flex; align-items: center; gap: 5px;
            background: #eef2ff; color: #4f46e5;
            padding: 4px 10px; border-radius: 20px;
            font-size: 0.8rem; font-weight: 600;
        }
        .badge-batiment {
            display: inline-flex; align-items: center; gap: 5px;
            background: #f0fdf4; color: #16a34a;
            padding: 4px 10px; border-radius: 20px;
            font-size: 0.8rem; font-weight: 500;
        }
        .badge-dispo {
            display: inline-flex; align-items: center; gap: 5px;
            background: #ecfdf5; color: #059669;
            padding: 4px 10px; border-radius: 20px;
            font-size: 0.8rem; font-weight: 500;
        }

    </style>
</head>
<body>

        
        <div class="main">
            <div class="topbar">
                <div class="page-title">Gestion des <span> Salles </span></div>
                <div style="font-size:.85rem;color:var(--muted)">
                    <i class="bi bi-calendar3 me-1"></i><?= date('d/m/Y') ?>
                </div>
            </div>
            <div class="row">
                <div class="col-4 ">
                    <div class="stat-card">
                        <div class="stat-icon" style="background:#eef2ff">
                            <i class="bi bi-building" style="color:#375e69"></i>
                        </div>
                        <div>
                            <div class="stat-val"><b><?= count($salles) ?></b></div>
                            <div class="stat-label">Salles enregistrées</div>
                        </div>
                    </div> 
                    <div class="stat-card">
                        <div class="stat-icon" style="background:#f0fdf4">
                            <i class="bi bi-door-open" style="color:#375e69"></i>
                        </div>
                        <div>
                            <?php
                                $nb_bat = count(array_unique(array_column(
                                    array_map(fn($s) => $s->toArray(), $salles), 'batiment'
                                )));
                            ?>
                            <div class="stat-val"><b><?= $nb_bat ?></b></div>
                            <div class="stat-label">Bâtiments</div>
                        </div>
                    </div>  
                    <div class="stat-card">
                        <div class="stat-icon" style="background:#fff7ed">
                            <i class="bi bi-calendar-check" style="color:#ea580c"></i>
                        </div>
                        <div>
                            <div class="stat-val"><b><?= count($disponibles) ?></b></div>
                            <div class="stat-label">Salles disponibles</div>
                        </div>
                    </div>
                    
                    <div class="card-head-title">
                        <i class="bi bi-calendar-check"></i> Disponibilité
                    </div>
                
                    <div class="card-body-custom">
                        <form method="GET" action="">
                            <div class="mb-3">
                                <label class="form-label-custom">Date</label>
                                <input type="date" name="date" class="form-control-custom"
                                        value="<?= htmlspecialchars($_GET['date'] ?? '') ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label-custom">Heure début</label>
                                <input type="time" name="heure_debut" class="form-control-custom"
                                        value="<?= htmlspecialchars($_GET['heure_debut'] ?? '') ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label-custom">Heure fin</label>
                                <input type="time" name="heure_fin" class="form-control-custom"
                                        value="<?= htmlspecialchars($_GET['heure_fin'] ?? '') ?>">
                            </div>
                            <button type="submit" name="check_dispo" value="1" class="btn-primary-custom">
                                <i class="bi bi-search me-1"></i>Vérifier
                            </button>
                        </form>

                        <?php if ($dispo_search): ?>
                        <div style="margin-top:16px">
                            <?php if (empty($disponibles)): ?>
                                <div style="text-align:center;color:var(--danger);font-size:.88rem;padding:10px ">
                                    <i class="bi bi-x-circle-fill me-1"></i>Aucune salle disponible
                                </div>
                            <?php else: ?>
                                <div style="font-size:.8rem;color:var(--muted);margin-bottom:8px">
                                    <?= count($disponibles) ?> salle(s) disponible(s) :
                                </div>
                                <?php foreach ($disponibles as $d): ?>
                                <div class="badge-dispo mb-2" style="display:flex">
                                    <i class="bi bi-check-circle-fill"></i>
                                    Salle <?= htmlspecialchars($d->getNumero_salle()) ?>
                                    — <?= htmlspecialchars($d->getBatiment()) ?>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        

                        </div>
                        <?php endif; ?>
                </div>
            </div>
                <div class="col-8">
                    <div class="card-custom mb-4">
                        <div class="card-head">
                            <div class="card-head-title">
                                <i class="bi bi-calendar-check"></i>Nouvelle Salle                                
                            </div>
                        </div>
                        <div class="card-body-custom">
                            <form method="POST" action="">
                                <?php if ($salle_edit): ?>
                                    <input type="hidden" name="id_salle" value="<?= $salle_edit->getId_salle() ?>">
                                <?php endif; ?>
                                <div class="mb-3">
                                    <label class="form-label-custom">Numéro de salle</label>
                                    <input 
                                        type="text"
                                        name="numero_salle"
                                        class="form-control-custom"
                                        placeholder="Ex : A101"
                                        title="Exemple valide : A101, B202..."
                                        value="<?= htmlspecialchars($salle_edit ? $salle_edit->getNumero_salle() : '') ?>"
                                        required
                                    >
                                </div>
                                <div class="mb-3">
                                    <label class="form-label-custom">Bâtiment</label>
                                    <input type="text"
                                            name="batiment"
                                            class="form-control-custom"
                                            placeholder="Ex : Bloc A, Bâtiment principal..."
                                            value="<?= htmlspecialchars($salle_edit ? $salle_edit->getBatiment() : '') ?>"
                                            required>
                                </div>

                                <button type="submit" class="btn-primary-custom">
                                    <i class="bi bi-<?= $salle_edit ? 'check-lg' : 'plus-lg' ?> me-1"></i>
                                    <?= $salle_edit ? 'Enregistrer' : 'Ajouter la salle' ?>
                                </button>
                                <?php if ($salle_edit): ?>
                                    <a href="salles.php"><button type="button" class="btn-secondary-custom">
                                        <i class="bi bi-x-circle me-1"></i>Annuler
                                    </button></a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                        
                    <div class="card-custom">
                        <div class="card-head">
                        <div class="card-head-title">
                            <i class="bi bi-list-ul"></i>
                            Liste des salles
                            <span style="background:#eef2ff;color:var(--accent);font-size:.75rem;padding:2px 8px;border-radius:20px;font-weight:600">
                            <?= count($salles) ?>
                            </span>
                        </div>
                        </div>
                        <div class="card-body-custom" style="padding-bottom:8px">

                        <!-- Recherche -->
                        <form method="GET" action="">
                            <div class="search-wrap">
                            <i class="bi bi-search"></i>
                            <input type="text"
                                    name="q"
                                    class="search-input"
                                    placeholder="Rechercher par numéro ou bâtiment..."
                                    value="<?= htmlspecialchars($motCle) ?>"
                                    oninput="this.form.submit()">
                            </div>
                        </form>

                        <!-- Tableau -->
                        <?php if (empty($salles)): ?>
                            <div class="empty-state">
                            <i class="bi bi-building-slash"></i>
                            <p><?= $motCle ? "Aucun résultat pour \"$motCle\"" : "Aucune salle enregistrée." ?></p>
                            </div>
                        <?php else: ?>
                            <div style="overflow-x:auto">
                            <table class="table-custom">
                                <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Numero</th>
                                    <th>Bâtiment</th>
                                    <th>ID Salle</th>
                                    <th style="text-align:center">Actions</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($salles as $i => $s): ?>
                                <tr>
                                    <td style="color:var(--muted);font-size:.82rem"><?= $i + 1 ?></td>
                                    <td>
                                    <span class="badge-salle">
                                        <i class="bi bi-door-open"></i>
                                        <?= htmlspecialchars($s->getNumero_salle()) ?>
                                    </span>
                                    </td>
                                    <td>
                                    <?php if ($s->getBatiment()): ?>
                                        <span class="badge-batiment">
                                        <i class="bi bi-building"></i>
                                        <?= htmlspecialchars($s->getBatiment()) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:var(--muted)">—</span>
                                    <?php endif; ?>
                                    </td>
                                    <td style="color:var(--muted);font-size:.85rem"><?= $s->getId_salle() ?></td>
                                    <td style="text-align:center">
                                    
                                    <a href="?supprimer=<?= $s->getId_salle() ?>"
                                        class="btn-icon del ms-1" title="Supprimer"
                                        onclick="return confirm('Supprimer cette salle ?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                            </div>
                        <?php endif; ?>
                        </div>
                    </div>   
                    
                </div> 
            
   
            

        </div>

  
</body>
</html>