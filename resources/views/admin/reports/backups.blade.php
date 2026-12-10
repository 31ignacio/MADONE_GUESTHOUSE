@extends('layouts.admin')
@section('title', 'Sauvegardes')
@section('actions')<form method="POST" action="{{ route('admin.backups.create') }}">@csrf<button class="btn btn-primary"><i class="ti ti-database-export me-1"></i>Créer une sauvegarde</button></form>@endsection
@section('content')
<div class="alert alert-info">La sauvegarde utilise <code>mysqldump</code> (installé avec MySQL). Si l'outil est introuvable, renseignez <code>MYSQLDUMP_PATH</code> dans le fichier <code>.env</code>. Téléchargez régulièrement les fichiers vers un support externe.<br>
La <strong>restauration</strong> se fait volontairement en ligne de commande pour éviter tout écrasement accidentel : <code>mysql -u USER -p NOM_BASE &lt; fichier.sql</code>.</div>
<div class="card"><div class="table-responsive"><table class="table card-table"><thead><tr><th>Fichier</th><th>Date</th><th>Taille</th><th></th></tr></thead><tbody>
@forelse($files as $f)<tr><td>{{ $f['name'] }}</td><td>{{ $f['date']->format('d/m/Y H:i') }}</td><td>{{ number_format($f['size'] / 1024, 0, ',', ' ') }} Ko</td><td class="text-end"><a class="btn btn-sm" href="{{ route('admin.backups.download', $f['name']) }}">Télécharger</a></td></tr>
@empty<tr><td colspan="4" class="text-center text-secondary py-3">Aucune sauvegarde.</td></tr>@endforelse</tbody></table></div></div>
@endsection
