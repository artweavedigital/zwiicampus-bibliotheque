<?php
/**
 * Module Bibliothèque — correctif serveur (MD/CBZ/EPUB) sans JS fragile
 * Compatible ZwiiCMS / ZwiiCampus (PHP 8.1+)
 */

class bibliotheque extends common {

	const VERSION = '1.9.7';
	const REALNAME = 'Bibliothèque';
	const DATADIRECTORY = self::DATA_DIR . 'bibliotheque/';

	public static $actions = [
		'config' => self::ROLE_EDITOR,
		'index'  => self::ROLE_VISITOR,
		'read'   => self::ROLE_VISITOR,
		'asset'  => self::ROLE_VISITOR,
		'diag'   => self::ROLE_ADMIN
	];

	public static $files = [];
	public static $error = '';
	public static $info = [];
	public static $read = [];

	public static function humanSize(int $bytes) : string {
		$units = ['o','Ko','Mo','Go','To'];
		$u = 0;
		$val = (float)$bytes;
		while ($val >= 1024 && $u < count($units)-1) { $val /= 1024; $u++; }
		return ($u === 0 ? (string)$bytes : number_format($val, 2, ',', ' ')) . ' ' . $units[$u];
	}

	/** ---------- Init / config ---------- */

	private function init() : void {
		// Instance data root
		if ($this->getData(['module', $this->getUrl(0), 'config']) === null) {
			$srcBase = 'bibliotheque';
			if (is_dir(self::FILE_DIR . 'source/bibliothequeS')) {
				$srcBase = 'bibliothequeS';
			}
			$this->setData(['module', $this->getUrl(0), 'config', [
				'sourceDir' => $srcBase,
				'includeSubdirs' => true,
				'safeMarkdown' => true,
				'cbzCacheImages' => true,
				'epubCacheChapters' => true
			]]);
		}
	}

	private function cfg(string $key, $default = null) {
		$v = $this->getData(['module', $this->getUrl(0), 'config', $key]);
		return $v === null ? $default : $v;
	}

	private function sourceBaseDir() : ?string {
		$src = (string) $this->cfg('sourceDir', 'bibliotheque');
		$base = realpath(self::FILE_DIR . 'source/' . $src);
		return ($base && is_dir($base)) ? $base : null;
	}

	private function cacheRoot(string $type, string $fileKey) : string {
		$root = self::TEMP_DIR . 'bibliotheque/' . $type . '/' . $fileKey . '/';
		if (!is_dir($root)) {
			@mkdir($root, 0755, true);
		}
		return $root;
	}

	/** ---------- Helpers: security / tokens ---------- */

	private function b64u_encode(string $s) : string {
		return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
	}
	private function b64u_decode(string $s) : string {
		$s = strtr($s, '-_', '+/');
		$pad = strlen($s) % 4;
		if ($pad) $s .= str_repeat('=', 4 - $pad);
		return (string) base64_decode($s, true);
	}

	private function cleanRel(string $rel) : string {
		$rel = str_replace('\\', '/', $rel);
		$rel = ltrim($rel, '/');
		// Collapse /./ and remove empty
		$parts = [];
		foreach (explode('/', $rel) as $p) {
			if ($p === '' || $p === '.') continue;
			if ($p === '..') { array_pop($parts); continue; }
			$parts[] = $p;
		}
		return implode('/', $parts);
	}

	private function resolveFile(string $token) : array {
		$base = $this->sourceBaseDir();
		if (!$base) return [null, 'Dossier source introuvable (config).'];

		$rel = $this->b64u_decode($token);
		if ($rel === '') return [null, 'Jeton invalide.'];

		$rel = $this->cleanRel($rel);
		$full = realpath($base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel));
		if (!$full || !is_file($full)) return [null, 'Fichier introuvable.'];

		// Security: ensure inside base
		$baseN = rtrim(str_replace('\\', '/', $base), '/') . '/';
		$fullN = str_replace('\\', '/', $full);
		if (strpos($fullN, $baseN) !== 0) return [null, 'Accès interdit.'];

		return [$full, null];
	}

	private function fileKey(string $fullPath) : string {
		// stable key without reading whole file
		$st = @stat($fullPath);
		$seed = $fullPath . '|' . ($st['size'] ?? 0) . '|' . ($st['mtime'] ?? 0);
		return substr(hash('sha256', $seed), 0, 24);
	}

	private function mimeFromExt(string $ext) : string {
		$ext = strtolower($ext);
		return match($ext) {
			'pdf'  => 'application/pdf',
			'md'   => 'text/html; charset=UTF-8',
			'epub' => 'application/epub+zip',
			'cbz'  => 'application/vnd.comicbook+zip',
			'jpg', 'jpeg' => 'image/jpeg',
			'png'  => 'image/png',
			'gif'  => 'image/gif',
			'webp' => 'image/webp',
			'svg'  => 'image/svg+xml',
			'css'  => 'text/css; charset=UTF-8',
			'js'   => 'application/javascript; charset=UTF-8',
			'xhtml','html','htm' => 'text/html; charset=UTF-8',
			default => 'application/octet-stream'
		};
	}

	/** ---------- Listing ---------- */

	private function listFiles() : void {
		self::$files = [];
		$base = $this->sourceBaseDir();
		if (!$base) {
			self::$error = 'Aucun fichier trouvé. Dépose tes fichiers dans site/file/source/bibliotheque (PDF, MD, EPUB, CBZ) ou configure le dossier source.';
			return;
		}
		$include = (bool) $this->cfg('includeSubdirs', true);
		$allowed = ['pdf','md','epub','cbz'];

		if ($include) {
			$it = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator($base, RecursiveDirectoryIterator::SKIP_DOTS),
				RecursiveIteratorIterator::SELF_FIRST
			);
			foreach ($it as $file) {
				if (!$file->isFile()) continue;
				$ext = strtolower(pathinfo($file->getFilename(), PATHINFO_EXTENSION));
				if (!in_array($ext, $allowed, true)) continue;
				$rel = str_replace('\\', '/', substr($file->getPathname(), strlen($base) + 1));
				self::$files[] = [
					'name' => $file->getFilename(),
					'rel' => $rel,
					'ext' => $ext,
					'size' => (int)$file->getSize(),
					'mtime' => (int)$file->getMTime(),
					'token' => $this->b64u_encode($rel)
				];
			}
		} else {
			foreach (scandir($base) as $name) {
				if ($name === '.' || $name === '..') continue;
				$full = $base . DIRECTORY_SEPARATOR . $name;
				if (!is_file($full)) continue;
				$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
				if (!in_array($ext, $allowed, true)) continue;
				self::$files[] = [
					'name' => $name,
					'rel' => $name,
					'ext' => $ext,
					'size' => (int)filesize($full),
					'mtime' => (int)filemtime($full),
					'token' => $this->b64u_encode($name)
				];
			}
		}

		usort(self::$files, function($a, $b){
			return strnatcasecmp($a['rel'], $b['rel']);
		});
	}

	/** ---------- Markdown ---------- */

	private function renderMarkdown(string $fullPath) : string {
		require_once __DIR__ . '/ressource/Parsedown.php';
		$md = @file_get_contents($fullPath);
		if ($md === false) return '<p>Impossible de lire le fichier.</p>';

		$pd = new Parsedown();
		$pd->setSafeMode((bool)$this->cfg('safeMarkdown', true));
		$html = $pd->text($md);

		// Wrap for theme consistency
		return '<div class="biblio-md">' . $html . '</div>';
	}

	/** ---------- CBZ ---------- */

	private function cbzManifest(string $fullPath, string $fileKey) : array {
		$cache = $this->cacheRoot('cbz', $fileKey);
		$manifestFile = $cache . 'manifest.json';
		if (is_file($manifestFile)) {
			$data = json_decode((string)file_get_contents($manifestFile), true);
			if (is_array($data) && isset($data['files'])) return $data;
		}

		if (!class_exists('ZipArchive')) {
			return ['error' => 'ZipArchive manquant sur le serveur. Active l’extension PHP zip.'];
		}

		$zip = new ZipArchive();
		if ($zip->open($fullPath) !== true) {
			return ['error' => 'Impossible d’ouvrir le CBZ.'];
		}

		$imgs = [];
		for ($i=0; $i<$zip->numFiles; $i++) {
			$st = $zip->statIndex($i);
			if (!is_array($st) || empty($st['name'])) continue;
			$name = $st['name'];
			if (str_ends_with($name, '/')) continue;
			$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
			if (!in_array($ext, ['jpg','jpeg','png','gif','webp'], true)) continue;
			$imgs[] = $name;
		}
		$zip->close();

		natcasesort($imgs);
		$imgs = array_values($imgs);

		$data = [
			'count' => count($imgs),
			'files' => $imgs,
			'generated' => time()
		];
		@file_put_contents($manifestFile, json_encode($data, JSON_UNESCAPED_UNICODE));

		return $data;
	}

	private function streamZipEntryToClient(string $zipPath, string $entryName, string $mime, ?string $cacheFile = null) : void {
		$zip = new ZipArchive();
		if ($zip->open($zipPath) !== true) {
			http_response_code(404);
			exit;
		}
		$stream = $zip->getStream($entryName);
		if (!$stream) {
			$zip->close();
			http_response_code(404);
			exit;
		}

		header('Content-Type: ' . $mime);
		header('Cache-Control: public, max-age=31536000');

		$fh = null;
		if ($cacheFile) {
			@mkdir(dirname($cacheFile), 0755, true);
			$fh = @fopen($cacheFile, 'wb');
		}

		while (!feof($stream)) {
			$buf = fread($stream, 8192);
			if ($buf === false) break;
			echo $buf;
			if ($fh) fwrite($fh, $buf);
		}
		if ($fh) fclose($fh);
		fclose($stream);
		$zip->close();
		exit;
	}

	private function serveCbzImage(string $token, int $page) : void {
		[$full, $err] = $this->resolveFile($token);
		if (!$full) { http_response_code(404); exit; }

		$key = $this->fileKey($full);
		$man = $this->cbzManifest($full, $key);
		if (isset($man['error'])) {
			header('Content-Type: text/plain; charset=UTF-8');
			echo $man['error'];
			exit;
		}

		$total = (int)$man['count'];
		if ($page < 1 || $page > $total) { http_response_code(404); exit; }

		$entry = $man['files'][$page - 1];
		$ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
		$mime = $this->mimeFromExt($ext);

		$cache = $this->cacheRoot('cbz', $key);
		$cacheFile = $cache . 'p' . $page . '.' . $ext;

		// Cache first: no ZipArchive if cached
		if (is_file($cacheFile)) {
			header('Content-Type: ' . $mime);
			header('Cache-Control: public, max-age=31536000');
			readfile($cacheFile);
			exit;
		}

		$doCache = (bool)$this->cfg('cbzCacheImages', true);
		$this->streamZipEntryToClient($full, $entry, $mime, $doCache ? $cacheFile : null);
	}

	/** ---------- EPUB ---------- */

	private function epubMeta(string $fullPath, string $fileKey) : array {
		$cache = $this->cacheRoot('epub', $fileKey);
		$metaFile = $cache . 'meta.json';
		if (is_file($metaFile)) {
			$data = json_decode((string)file_get_contents($metaFile), true);
			if (is_array($data) && isset($data['spine'])) return $data;
		}

		if (!class_exists('ZipArchive')) {
			return ['error' => 'ZipArchive manquant sur le serveur. Active l’extension PHP zip.'];
		}

		$zip = new ZipArchive();
		if ($zip->open($fullPath) !== true) {
			return ['error' => 'Impossible d’ouvrir l’EPUB.'];
		}

		$container = $zip->getFromName('META-INF/container.xml');
		if ($container === false) { $zip->close(); return ['error' => 'EPUB invalide (container.xml).']; }

		$containerXml = new DOMDocument();
		libxml_use_internal_errors(true);
		$containerXml->loadXML($container, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
		$rootfiles = $containerXml->getElementsByTagName('rootfile');
		if ($rootfiles->length < 1) { $zip->close(); return ['error' => 'EPUB invalide (rootfile).']; }
		$opfPath = $rootfiles->item(0)->getAttribute('full-path');
		if (!$opfPath) { $zip->close(); return ['error' => 'EPUB invalide (opf).']; }

		$opf = $zip->getFromName($opfPath);
		if ($opf === false) { $zip->close(); return ['error' => 'EPUB invalide (opf introuvable).']; }

		$opfXml = new DOMDocument();
		$opfXml->loadXML($opf, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

		$manifest = [];
		foreach ($opfXml->getElementsByTagName('item') as $item) {
			$id = $item->getAttribute('id');
			$href = $item->getAttribute('href');
			$media = $item->getAttribute('media-type');
			if ($id && $href) {
				$manifest[$id] = ['href' => $href, 'media' => $media];
			}
		}

		$spine = [];
		foreach ($opfXml->getElementsByTagName('itemref') as $itemref) {
			$idref = $itemref->getAttribute('idref');
			if ($idref && isset($manifest[$idref])) $spine[] = $idref;
		}

		$title = '';
		$dcTitle = $opfXml->getElementsByTagName('title');
		if ($dcTitle->length) $title = $dcTitle->item(0)->textContent;

		$zip->close();

		$meta = [
			'opf' => $opfPath,
			'opfDir' => rtrim(str_replace('\\','/', dirname($opfPath)), '/') . '/',
			'title' => $title,
			'manifest' => $manifest,
			'spine' => $spine,
			'count' => count($spine),
			'generated' => time()
		];
		@file_put_contents($metaFile, json_encode($meta, JSON_UNESCAPED_UNICODE));
		return $meta;
	}

	private function epubResolvePath(string $baseDir, string $rel) : string {
		$baseDir = str_replace('\\','/', $baseDir);
		$rel = str_replace('\\','/', $rel);

		if ($rel === '' || str_starts_with($rel, 'data:')) return $rel;
		// Absolute inside zip
		if (str_starts_with($rel, '/')) return ltrim($rel, '/');

		$path = $baseDir . $rel;
		$parts = [];
		foreach (explode('/', $path) as $p) {
			if ($p === '' || $p === '.') continue;
			if ($p === '..') { array_pop($parts); continue; }
			$parts[] = $p;
		}
		return implode('/', $parts);
	}

	private function epubRewriteHtml(string $html, string $token, string $opfDir, string $chapterPath) : string {
		$doc = new DOMDocument();
		libxml_use_internal_errors(true);
		$doc->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

		$chapterDir = rtrim(str_replace('\\','/', dirname($chapterPath)), '/') . '/';
		$baseUrl = helper::baseUrl() . $this->getUrl(0) . '/asset/epub-res/' . $token . '/';

		$map = [
			['tag' => 'img', 'attr' => 'src'],
			['tag' => 'image', 'attr' => 'xlink:href'],
			['tag' => 'link', 'attr' => 'href'],
			['tag' => 'script', 'attr' => 'src'],
			['tag' => 'source', 'attr' => 'src'],
			['tag' => 'a', 'attr' => 'href'],
		];

		foreach ($map as $m) {
			$nodes = $doc->getElementsByTagName($m['tag']);
			foreach ($nodes as $node) {
				if (!$node->hasAttribute($m['attr'])) continue;
				$val = trim($node->getAttribute($m['attr']));
				if ($val === '' || str_starts_with($val, '#')) continue;
				if (preg_match('#^(https?:|mailto:|tel:|data:)#i', $val)) continue;

				// For <a href="chapter.xhtml"> allow rewriting to chapter route if inside spine is too complex
				$abs = $this->epubResolvePath($chapterDir, $val);
				$node->setAttribute($m['attr'], $baseUrl . $this->b64u_encode($abs));
			}
		}

		// Inject minimal responsive style
		$style = $doc->createElement('style', 'html{scroll-behavior:smooth} body{max-width:80ch;margin:0 auto;padding:1rem;line-height:1.6}');
		$heads = $doc->getElementsByTagName('head');
		if ($heads->length) {
			$heads->item(0)->appendChild($style);
		}

		$out = $doc->saveHTML();
		return $out ?: $html;
	}

	private function serveEpubChapter(string $token, int $index) : void {
		[$full, $err] = $this->resolveFile($token);
		if (!$full) { http_response_code(404); exit; }

		$key = $this->fileKey($full);
		$meta = $this->epubMeta($full, $key);
		if (isset($meta['error'])) {
			header('Content-Type: text/plain; charset=UTF-8');
			echo $meta['error'];
			exit;
		}

		$count = (int)$meta['count'];
		if ($index < 1 || $index > $count) { http_response_code(404); exit; }

		$cache = $this->cacheRoot('epub', $key);
		$cacheFile = $cache . 'c' . $index . '.html';

		if ((bool)$this->cfg('epubCacheChapters', true) && is_file($cacheFile)) {
			header('Content-Type: text/html; charset=UTF-8');
			header('Cache-Control: public, max-age=31536000');
			readfile($cacheFile);
			exit;
		}

		$idref = $meta['spine'][$index - 1];
		$item = $meta['manifest'][$idref] ?? null;
		if (!$item) { http_response_code(404); exit; }

		$chapterPath = $this->epubResolvePath($meta['opfDir'], $item['href']);

		$zip = new ZipArchive();
		if ($zip->open($full) !== true) { http_response_code(404); exit; }
		$html = $zip->getFromName($chapterPath);
		$zip->close();
		if ($html === false) { http_response_code(404); exit; }

		$rewritten = $this->epubRewriteHtml($html, $token, $meta['opfDir'], $chapterPath);

		header('Content-Type: text/html; charset=UTF-8');
		header('Cache-Control: public, max-age=31536000');
		echo $rewritten;

		if ((bool)$this->cfg('epubCacheChapters', true)) {
			@file_put_contents($cacheFile, $rewritten);
		}
		exit;
	}

	private function serveEpubRes(string $token, string $pathToken) : void {
		[$full, $err] = $this->resolveFile($token);
		if (!$full) { http_response_code(404); exit; }

		$key = $this->fileKey($full);
		$path = $this->b64u_decode($pathToken);
		$path = $this->cleanRel($path);
		if ($path === '') { http_response_code(404); exit; }

		$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
		$mime = $this->mimeFromExt($ext);

		$cache = $this->cacheRoot('epub', $key) . 'res/';
		$cacheFile = $cache . $path;

		if (is_file($cacheFile)) {
			header('Content-Type: ' . $mime);
			header('Cache-Control: public, max-age=31536000');
			readfile($cacheFile);
			exit;
		}

		if (!class_exists('ZipArchive')) { http_response_code(404); exit; }

		$this->streamZipEntryToClient($full, $path, $mime, $cacheFile);
	}

	/** ---------- Actions ---------- */

	public function index() {
		$this->init();
		self::$error = '';
		$this->listFiles();

		$this->addOutput([
			'title' => 'Bibliothèque',
			'view' => 'index'
		]);
	}

	public function read() {
		$this->init();
		$token = (string)$this->getUrl(2);
		if ($token === '') {
			$this->addOutput(['redirect' => helper::baseUrl() . $this->getUrl(0)]);
			return;
		}

		[$full, $err] = $this->resolveFile($token);
		if (!$full) {
			self::$error = $err ?: 'Fichier introuvable.';
			$this->addOutput(['title' => 'Lecture', 'view' => 'read']);
			return;
		}

		$rel = $this->b64u_decode($token);
		$rel = $this->cleanRel($rel);
		$ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
		$key = $this->fileKey($full);

		self::$read = [
			'token' => $token,
			'rel' => $rel,
			'ext' => $ext,
			'key' => $key,
			'title' => basename($rel)
		];

		// Prepare viewer data
		if ($ext === 'md') {
			self::$read['html'] = $this->renderMarkdown($full);
		} elseif ($ext === 'cbz') {
			$man = $this->cbzManifest($full, $key);
			self::$read['cbz'] = $man;
		} elseif ($ext === 'epub') {
			$meta = $this->epubMeta($full, $key);
			self::$read['epub'] = $meta;
		}

		$this->addOutput([
			'title' => 'Lecture',
			'view' => 'read'
		]);
	}

	public function asset() {
		$this->init();
		$kind = (string)$this->getUrl(2);

		// PDF direct
		if ($kind === 'pdf') {
			$token = (string)$this->getUrl(3);
			[$full, $err] = $this->resolveFile($token);
			if (!$full) { http_response_code(404); exit; }
			header('Content-Type: application/pdf');
			header('Content-Disposition: inline; filename="' . basename($full) . '"');
			header('Cache-Control: public, max-age=31536000');
			readfile($full);
			exit;
		}

		// CBZ image
		if ($kind === 'cbz') {
			$token = (string)$this->getUrl(3);
			$page = (int)$this->getUrl(4);
			$this->serveCbzImage($token, $page);
			exit;
		}

		// EPUB chapter
		if ($kind === 'epub-chapter') {
			$token = (string)$this->getUrl(3);
			$idx = (int)$this->getUrl(4);
			$this->serveEpubChapter($token, $idx);
			exit;
		}

		// EPUB resource (img/css)
		if ($kind === 'epub-res') {
			$token = (string)$this->getUrl(3);
			$pathToken = (string)$this->getUrl(4);
			$this->serveEpubRes($token, $pathToken);
			exit;
		}

		http_response_code(404);
		exit;
	}

	public function diag() {
		$this->init();
		$base = $this->sourceBaseDir();
		$zipOk = class_exists('ZipArchive');

		$count = 0;
		if ($base) {
			$this->listFiles();
			$count = is_array(self::$files) ? count(self::$files) : 0;
		}

		self::$info = [
			'version' => self::VERSION,
			'zip' => $zipOk ? 'OK' : 'NON',
			'sourceDir' => (string)$this->cfg('sourceDir', ''),
			'sourceRealpath' => $base ?: '',
			'includeSubdirs' => (bool)$this->cfg('includeSubdirs', true),
			'count' => $count,
			'php' => PHP_VERSION
		];

		$this->addOutput([
			'title' => 'Diagnostic',
			'view' => 'diag'
		]);
	}

	public function config() {
		$this->init();

		if ($this->isPost()) {
			$src = $this->getInput('bibliothequeSourceDir', helper::FILTER_STRING_SHORT);
			$src = trim((string)$src);
			$inc = $this->getInput('bibliothequeIncludeSubdirs', helper::FILTER_BOOLEAN);
			$safeMd = $this->getInput('bibliothequeSafeMarkdown', helper::FILTER_BOOLEAN);
			$cbzCache = $this->getInput('bibliothequeCbzCacheImages', helper::FILTER_BOOLEAN);
			$epubCache = $this->getInput('bibliothequeEpubCacheChapters', helper::FILTER_BOOLEAN);

			$this->setData(['module', $this->getUrl(0), 'config', [
				'sourceDir' => $src !== '' ? $src : 'bibliotheque',
				'includeSubdirs' => (bool)$inc,
				'safeMarkdown' => (bool)$safeMd,
				'cbzCacheImages' => (bool)$cbzCache,
				'epubCacheChapters' => (bool)$epubCache
			]]);

			$this->addOutput([
				'notification' => 'Configuration enregistrée',
				'state' => true,
				'redirect' => helper::baseUrl() . $this->getUrl(0) . '/config'
			]);
			return;
		}

		$this->addOutput([
			'title' => 'Configuration',
			'view' => 'config'
		]);
	}
}
