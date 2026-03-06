<?php if (bibliotheque::$error): ?>
	<?php echo template::speech(bibliotheque::$error); ?>
<?php else: ?>
	<style>
		/* Look proche 1.8 : léger, lignes fines, boutons discrets */
		.biblioToolbar{display:flex;gap:.75rem;align-items:center;justify-content:space-between;margin:.5rem 0 1rem 0;flex-wrap:wrap}
		.biblioPathHint{opacity:.75;font-size:.95rem}
		.biblioFilter{max-width:320px;width:100%}
		.biblioGroup{border:1px solid rgba(0,0,0,.08);border-radius:.35rem;margin:.75rem 0;overflow:hidden}
		.biblioGroup>summary{cursor:pointer;list-style:none;padding:.55rem .75rem;background:rgba(0,0,0,.02);display:flex;gap:.6rem;align-items:center}
		.biblioGroup>summary::-webkit-details-marker{display:none}
		.biblioFolder{font-weight:600}
		.biblioCount{margin-left:auto;opacity:.75;font-size:.9rem}
		.biblioInner{padding:.25rem .75rem .75rem .75rem}
		.biblioBtn{padding:.22rem .45rem !important;border-radius:.28rem !important}
		.biblioBtn i{font-size:.9rem}
		.biblioTiny{opacity:.7;font-size:.9rem}
		/* Tables Zwii : évite l'effet “pavé” */
		#biblioIndex table{margin:0}
		#biblioIndex td,#biblioIndex th{vertical-align:middle}
		#biblioIndex td:last-child{text-align:right}
	</style>

	<div id="biblioIndex">
		<div class="biblioToolbar">
			<div>
				<div class="biblioPathHint">
					<?php
					$src = (string)($this->getData(['module', $this->getUrl(0), 'config', 'sourceDir']) ?? 'bibliotheque');
					echo 'Dossier source — <strong>site/file/source/' . htmlspecialchars($src) . '/</strong>';
					?>
				</div>
				<div class="biblioTiny">Astuce : clique sur un dossier pour afficher/masquer son contenu.</div>
			</div>
			<div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
				<input id="biblioFilter" class="biblioFilter" type="search" placeholder="Filtrer (nom, type, dossier…)" aria-label="Filtrer" />
			</div>
		</div>

		<?php if (bibliotheque::$files): ?>
			<?php
			// Regroupe par dossier pour éviter les chemins longs "numerique/alibedu.cbz"
			$groups = [];
			foreach (bibliotheque::$files as $f) {
				$dir = str_replace('\\', '/', dirname($f['rel']));
				if ($dir === '.' || $dir === '/') $dir = '';
				if (!isset($groups[$dir])) $groups[$dir] = [];
				$groups[$dir][] = $f;
			}
			ksort($groups, SORT_NATURAL | SORT_FLAG_CASE);

			function biblioFolderLabel(string $dir): string {
				if ($dir === '') return 'Racine';
				// rendu plus lisible
				return str_replace('/', ' › ', $dir);
			}
			?>

			<?php foreach ($groups as $dir => $files): ?>
				<?php
				$open = ($dir === '' || count($groups) <= 3) ? ' open' : '';
				$folderId = 'biblioGroup' . md5($dir);
				$rows = [];
				foreach ($files as $f) {
					$rows[] = [
						basename($f['rel']),
						strtoupper($f['ext']),
						bibliotheque::humanSize((int)$f['size']),
						helper::dateUTF8('%d/%m/%Y %H:%M', $f['mtime'], self::$i18nUI),
						template::button('biblioRead' . md5($f['token']), [
							'href' => helper::baseUrl() . $this->getUrl(0) . '/read/' . $f['token'],
							'value' => template::ico('eye'),
							'help'  => 'Lire',
							'class' => 'biblioBtn'
						])
					];
				}
				?>
				<details class="biblioGroup" id="<?php echo $folderId; ?>"<?php echo $open; ?> data-folder="<?php echo htmlspecialchars($dir); ?>">
					<summary>
						<span><?php echo template::ico('folder'); ?></span>
						<span class="biblioFolder"><?php echo htmlspecialchars(biblioFolderLabel($dir)); ?></span>
						<span class="biblioCount"><?php echo count($files); ?> fichier(s)</span>
					</summary>
					<div class="biblioInner">
						<?php echo template::table([6,1,2,2,1], $rows, ['Fichier', 'Type', 'Taille', 'Modifié', '']); ?>
					</div>
				</details>
			<?php endforeach; ?>

			<script>
			(function(){
				const input = document.getElementById('biblioFilter');
				if(!input) return;
				const groups = Array.from(document.querySelectorAll('#biblioIndex details.biblioGroup'));

				function applyFilter(){
					const q = (input.value || '').trim().toLowerCase();
					let any = false;

					groups.forEach(g => {
						const rows = Array.from(g.querySelectorAll('tbody tr'));
						let visibleInGroup = 0;

						rows.forEach(tr => {
							const txt = tr.textContent.toLowerCase();
							const ok = (q === '') || txt.includes(q);
							tr.style.display = ok ? '' : 'none';
							if(ok) visibleInGroup++;
						});

						// Affiche/masque le groupe entier
						const showGroup = (q === '') || visibleInGroup > 0 || (g.dataset.folder || '').toLowerCase().includes(q);
						g.style.display = showGroup ? '' : 'none';
						if(showGroup) any = true;
						// Ouvre automatiquement les groupes qui matchent
						if(q !== '' && showGroup && visibleInGroup > 0) g.open = true;
					});
				}

				input.addEventListener('input', applyFilter);
				applyFilter();
			})();
			</script>
		<?php else: ?>
			<?php echo template::speech('Aucun fichier trouvé.'); ?>
		<?php endif; ?>
	</div>
<?php endif; ?>

<div class="moduleVersion">Version n° <?php echo bibliotheque::VERSION; ?></div>
