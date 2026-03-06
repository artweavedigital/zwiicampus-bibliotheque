<?php if (bibliotheque::$error): ?>
	<?php echo template::speech(bibliotheque::$error); ?>
<?php else: ?>
	<style>
		/* Look proche 1.8 : commandes sobres, lisibles, sans “gros boutons” */
		.biblioHead{display:flex;gap:.75rem;align-items:flex-start;margin-bottom:1rem}
		.biblioHead h2{margin:0}
		.biblioHead p{margin:.25rem 0 0 0;opacity:.75}
		.biblioBackBtn{padding:.22rem .45rem !important;border-radius:.28rem !important}
		.biblioPanel{border:1px solid rgba(0,0,0,.08);border-radius:.4rem;overflow:hidden}
		.biblioFrame{width:100%;height:80vh;border:0}
		.biblioMd{max-width:88ch;margin:0 auto;padding:1rem;line-height:1.65}
		.biblioMd h1,.biblioMd h2,.biblioMd h3{margin-top:1.2em}
		.biblioMd img{max-width:100%;height:auto}

		.biblioControls{display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;margin:.5rem 0 1rem 0}
		.biblioNavBtn{display:inline-flex;align-items:center;gap:.35rem;border:1px solid rgba(0,0,0,.12);background:rgba(0,0,0,.02);padding:.22rem .5rem;border-radius:.28rem;cursor:pointer}
		.biblioNavBtn:hover{background:rgba(0,0,0,.04)}
		.biblioNavBtn:disabled{opacity:.45;cursor:not-allowed}
		.biblioInfo{opacity:.75}
		.biblioPageInput{width:5.5rem;padding:.22rem .35rem;border:1px solid rgba(0,0,0,.12);border-radius:.28rem}
		.biblioHint{opacity:.65;font-size:.92rem}
		.biblioImg{max-width:100%;height:auto;border-radius:.4rem;border:1px solid rgba(0,0,0,.08)}
	
        /* Surpasse les styles globaux Zwii (boutons/input full-width) */
        .biblioControls button, .biblioControls .biblioNavBtn{width:auto !important;min-width:0 !important;display:inline-flex !important}
        .biblioControls input, .biblioControls select{width:auto !important;display:inline-block !important}
        .biblioToolbar{display:flex;align-items:center;justify-content:space-between;gap:.5rem;flex-wrap:wrap;
            padding:.4rem .55rem;margin:.5rem 0 1rem 0;border:1px solid rgba(0,0,0,.08);border-radius:.45rem;background:rgba(0,0,0,.015)}
        .biblioToolGroup{display:inline-flex;align-items:center;gap:.35rem;flex-wrap:wrap}
        .biblioBtnMini{display:inline-flex !important;align-items:center;justify-content:center;gap:.35rem;
            border:1px solid rgba(0,0,0,.12) !important;background:rgba(0,0,0,.02) !important;
            padding:.16rem .42rem !important;border-radius:.32rem !important;cursor:pointer;
            line-height:1.2 !important;font-size:.92rem !important}
        .biblioBtnMini:hover{background:rgba(0,0,0,.04) !important}
        .biblioBtnMini:disabled{opacity:.45;cursor:not-allowed}
        .biblioLabel{opacity:.75;font-size:.92rem}
        .biblioInputMini{width:4.75rem !important;padding:.16rem .35rem !important;border:1px solid rgba(0,0,0,.12) !important;border-radius:.32rem !important}
        .biblioSelectMini{max-width:min(360px, 62vw);padding:.16rem .35rem !important;border:1px solid rgba(0,0,0,.12) !important;border-radius:.32rem !important}
        .biblioCounter{opacity:.85;font-size:.95rem}
        .biblioCounter strong{font-weight:600}
        .biblioHintRow{margin:.25rem 0 1rem 0;opacity:.65;font-size:.92rem}
        .biblioMeta{margin:.15rem 0 0 0;display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;opacity:.75}
        .biblioPill{display:inline-block;padding:.08rem .45rem;border:1px solid rgba(0,0,0,.12);border-radius:999px;background:rgba(0,0,0,.02);font-size:.86rem}
    
	</style>

	<div class="biblioHead">
		<div>
			<?php echo template::button('biblioBack', [
				'class' => 'buttonGrey biblioBackBtn',
				'href' => helper::baseUrl() . $this->getUrl(0),
				'value' => template::ico('left'),
				'help' => 'Retour'
			]); ?>
		</div>
		<div style="flex:1">
			<h2><?php echo htmlspecialchars(bibliotheque::$read['title']); ?></h2>
			<?php
			$rel = (string) bibliotheque::$read['rel'];
			$rel = str_replace('\\', '/', $rel);
			$dir = trim(dirname($rel), '.');
			if($dir === '' || $dir === '.') $dir = 'racine';
		?>
			<p class="biblioMeta"><span class="biblioPill">Dossier</span><span><?php echo htmlspecialchars($dir); ?></span></p>
		</div>
	</div>

	<?php $ext = bibliotheque::$read['ext']; $token = bibliotheque::$read['token']; ?>

	<?php if ($ext === 'pdf'): ?>
		<div class="biblioPanel" style="height:80vh;">
			<iframe src="<?php echo helper::baseUrl() . $this->getUrl(0) . '/asset/pdf/' . $token; ?>" class="biblioFrame" loading="lazy"></iframe>
		</div>

	<?php elseif ($ext === 'md'): ?>
		<div class="biblioPanel">
			<div class="biblioMd">
				<?php
				// rendu serveur (Parsedown) déjà préparé dans $read['html']
				// on applique une classe “biblioMd” pour retrouver un look simple (proche 1.8)
				$html = (string) bibliotheque::$read['html'];
				// remplace l'enveloppe si besoin
				echo str_replace('class="biblio-md"', 'class="biblioMd"', $html);
				?>
			</div>
		</div>

	<?php elseif ($ext === 'cbz'): ?>
		<?php if (!empty(bibliotheque::$read['cbz']['error'])): ?>
			<?php echo template::speech(bibliotheque::$read['cbz']['error']); ?>
		<?php else: ?>
			<?php $total = (int) (bibliotheque::$read['cbz']['count'] ?? 0); ?>

			<div class="biblioToolbar" aria-label="Navigation CBZ">
				<div class="biblioToolGroup">
					<button type="button" id="cbzPrev" class="biblioBtnMini" title="Page précédente" aria-label="Page précédente"><?php echo template::ico('left'); ?></button>
					<button type="button" id="cbzNext" class="biblioBtnMini" title="Page suivante" aria-label="Page suivante"><?php echo template::ico('right'); ?></button>
				</div>
				<div class="biblioToolGroup">
					<span class="biblioCounter"><strong id="cbzCur">1</strong><span id="cbzInfo" class="biblioCounter"></span></span>
				</div>
				<div class="biblioToolGroup">
					<label class="biblioLabel" for="cbzPage">Aller à</label>
					<input id="cbzPage" class="biblioInputMini" type="number" min="1" max="<?php echo $total; ?>" value="1" />
				</div>
			</div>
			<div class="biblioHintRow">Clic sur l’image — page suivante (Maj — précédente). Clavier : ← →</div>

			<div style="text-align:center;">
				<img id="cbzImg" alt="" class="biblioImg" loading="eager" />
			</div>

			<script>
			(function(){
				const token = <?php echo json_encode($token); ?>;
				const base = <?php echo json_encode(helper::baseUrl() . $this->getUrl(0) . '/asset/cbz/' . $token . '/'); ?>;
				const total = <?php echo (int)$total; ?>;

				let p = 1;
				const img = document.getElementById('cbzImg');
				const cur = document.getElementById('cbzCur');
				const info = document.getElementById('cbzInfo');
				const input = document.getElementById('cbzPage');
				const prev = document.getElementById('cbzPrev');
				const next = document.getElementById('cbzNext');

				function clamp(v){
					v = parseInt(v, 10);
					if(isNaN(v)) v = 1;
					return Math.max(1, Math.min(total || 1, v));
				}

				function render(){
					if(!total){
						cur.textContent = '0';
					info.textContent = ' CBZ vide';
						prev.disabled = true;
						next.disabled = true;
						return;
					}
					p = clamp(p);
					img.src = base + String(p);
					input.value = String(p);
					cur.textContent = String(p);
					info.textContent = ' / ' + total;
					prev.disabled = (p <= 1);
					next.disabled = (p >= total);
				}

				prev.addEventListener('click', function(){ p--; render(); });
				next.addEventListener('click', function(){ p++; render(); });
				input.addEventListener('change', function(){ p = clamp(input.value); render(); });

				document.addEventListener('keydown', function(e){
					if(e.key === 'ArrowLeft'){ p--; render(); }
					if(e.key === 'ArrowRight'){ p++; render(); }
				});

				img.addEventListener('click', function(e){
					if(e.shiftKey){ p--; } else { p++; }
					render();
				});

				render();
			})();
			</script>
		<?php endif; ?>

	<?php elseif ($ext === 'epub'): ?>
		<?php if (!empty(bibliotheque::$read['epub']['error'])): ?>
			<?php echo template::speech(bibliotheque::$read['epub']['error']); ?>
		<?php else: ?>
			<?php $count = (int)(bibliotheque::$read['epub']['count'] ?? 0); ?>

			<div class="biblioToolbar" aria-label="Navigation EPUB">
				<div class="biblioToolGroup">
					<button type="button" id="epubPrev" class="biblioBtnMini" title="Chapitre précédent" aria-label="Chapitre précédent"><?php echo template::ico('left'); ?></button>
					<button type="button" id="epubNext" class="biblioBtnMini" title="Chapitre suivant" aria-label="Chapitre suivant"><?php echo template::ico('right'); ?></button>
				</div>
				<div class="biblioToolGroup">
					<label class="biblioLabel" for="epubChap">Sommaire</label>
					<select id="epubChap" class="biblioSelectMini">
						<?php for($i=1;$i<=$count;$i++): ?>
							<option value="<?php echo $i; ?>"><?php echo 'Chapitre ' . $i; ?></option>
						<?php endfor; ?>
					</select>
				</div>
				<div class="biblioToolGroup">
					<span id="epubInfo" class="biblioCounter"><?php echo ($count ? '1 / ' . $count : ''); ?></span>
				</div>
			</div>
			<div class="biblioHintRow">Clavier : ← →</div>

			<div class="biblioPanel" style="height:80vh;">
				<iframe id="epubFrame" class="biblioFrame" loading="lazy"></iframe>
			</div>

			<script>
			(function(){
				const base = <?php echo json_encode(helper::baseUrl() . $this->getUrl(0) . '/asset/epub-chapter/' . $token . '/'); ?>;
				const count = <?php echo (int)$count; ?>;
				const sel = document.getElementById('epubChap');
				const frame = document.getElementById('epubFrame');
				const info = document.getElementById('epubInfo');
				const prev = document.getElementById('epubPrev');
				const next = document.getElementById('epubNext');

				let idx = 1;
				function clamp(v){
					v = parseInt(v, 10);
					if(isNaN(v)) v = 1;
					return Math.max(1, Math.min(count || 1, v));
				}
				function load(){
					if(!count){
						info.textContent = '';
						prev.disabled = true;
						next.disabled = true;
						return;
					}
					idx = clamp(idx);
					sel.value = String(idx);
					frame.src = base + String(idx);
					info.textContent = idx + ' / ' + count;
					prev.disabled = (idx <= 1);
					next.disabled = (idx >= count);
				}

				prev.addEventListener('click', function(){ idx--; load(); });
				next.addEventListener('click', function(){ idx++; load(); });
				sel.addEventListener('change', function(){ idx = clamp(sel.value); load(); });

				document.addEventListener('keydown', function(e){
					if(e.key === 'ArrowLeft'){ idx--; load(); }
					if(e.key === 'ArrowRight'){ idx++; load(); }
				});

				load();
			})();
			</script>
		<?php endif; ?>
	<?php else: ?>
		<?php echo template::speech('Format non supporté.'); ?>
	<?php endif; ?>
<?php endif; ?>

<div class="moduleVersion">Version n° <?php echo bibliotheque::VERSION; ?></div>
