<?php

namespace Bernskiold\LaravelTarpit\Http\Controllers;

use Bernskiold\LaravelTarpit\Enums\Trap;
use Bernskiold\LaravelTarpit\Support\Disguise;
use Bernskiold\LaravelTarpit\Support\FakeFolder;
use Bernskiold\LaravelTarpit\Tarpit;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Answers 403, and leaks the address of a copy in the error page. Below that
 * address, each folder contains more folders.
 */
class FolderTrap
{
    public function __invoke(Request $request, Tarpit $tarpit, string $path = ''): Response
    {
        $root = route('tarpit.folders', absolute: false);
        $key = substr(bin2hex(Tarpit::secret('folders')), 0, Tarpit::random('folders-length')->getInt(16, 40));
        $segments = array_values(array_filter(explode('/', $path), fn (string $segment) => $segment !== ''));

        // Only a visitor that read the error page knows the key.
        if (! hash_equals($key, $segments[0] ?? '')) {
            return $this->forbidden(Disguise::text('folder_errors', [':path' => "{$root}/{$key}/"]));
        }

        $tarpit->catch(Trap::Folders, $request);

        $last = $segments[count($segments) - 1];

        if (! str_contains($last, '.')) {
            return $this->listing($root.'/'.implode('/', $segments));
        }

        $folder = new FakeFolder($root.'/'.implode('/', array_slice($segments, 0, -1)));
        $contents = $folder->file($last);

        if ($contents === null) {
            return $this->forbidden(Disguise::text('archive_errors', [':path' => $folder->nextFolder().'/']));
        }

        return new Response($contents, 200, [...Tarpit::headers(), 'Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /**
     * The links are absolute. Some servers remove the slash at the end of a
     * URL, and then a relative link goes to the wrong folder.
     */
    private function listing(string $path): Response
    {
        $folder = new FakeFolder($path);
        $rows = '<a href="'.$this->link(dirname($path)).'/">../</a>'."\n";

        foreach ($folder->folders() as $item) {
            $rows .= $this->row($path, $item['name'].'/', $item['date'], '-');
        }

        foreach ($folder->files() as $item) {
            $rows .= $this->row($path, $item['name'], $item['date'], (string) $item['size']);
        }

        $title = 'Index of '.e($path).'/';

        return $this->html("<html>\n<head><title>{$title}</title></head>\n<body>\n<h1>{$title}</h1><hr><pre>{$rows}</pre><hr></body>\n</html>\n", 200);
    }

    private function row(string $path, string $name, string $date, string $size): string
    {
        return '<a href="'.$this->link($path.'/'.$name).'">'.$name.'</a>'
            .str_repeat(' ', max(1, 51 - strlen($name))).$date.str_pad($size, 20, ' ', STR_PAD_LEFT)."\n";
    }

    private function link(string $path): string
    {
        return implode('/', array_map('rawurlencode', explode('/', $path)));
    }

    /**
     * The comment can contain text from the URL, so the page escapes it. The
     * escaped text cannot close the comment.
     */
    private function forbidden(string $comment): Response
    {
        $comment = e($comment);

        return $this->html("<html>\n<head><title>403 Forbidden</title></head>\n<body>\n<center><h1>403 Forbidden</h1></center>\n<hr><center>nginx</center>\n<!-- {$comment} -->\n</body>\n</html>\n", 403);
    }

    private function html(string $content, int $status): Response
    {
        return new Response($content, $status, [...Tarpit::headers(), 'Content-Type' => 'text/html; charset=UTF-8']);
    }
}
