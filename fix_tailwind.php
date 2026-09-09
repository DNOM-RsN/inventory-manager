<?php

function replaceInFile($filePath)
{
    $content = file_get_contents($filePath);
    $original = $content;

    // 1. !class -> class!
    // Example: !text-sm -> text-sm!
    // Example: sm:!text-[12px] -> sm:text-[12px]!
    // We match optional prefix (like sm: hover: etc), then !, then the rest of the class.
    $content = preg_replace('/([a-z0-9\-]+:)?!([a-z0-9\-]+(?:\[[^\]]+\])?)/i', '$1$2!', $content);

    // 2. Pixel arbitrary values to Tailwind spacing
    // We match class prefixes like w-, h-, m-, p-, gap-, top-, right-, bottom-, left-, min-w-, min-h- etc
    $spacingPrefixes = ['w-', 'h-', 'm-', 'mt-', 'mb-', 'ml-', 'mr-', 'mx-', 'my-', 'p-', 'pt-', 'pb-', 'pl-', 'pr-', 'px-', 'py-', 'gap-', 'top-', 'right-', 'bottom-', 'left-', 'min-w-', 'min-h-', 'max-w-', 'max-h-', '-top-', '-right-', '-bottom-', '-left-', '-mt-', '-mb-', '-ml-', '-mr-', '-mx-', '-my-'];

    foreach ($spacingPrefixes as $prefix) {
        $content = preg_replace_callback('/([a-z0-9\-:]+)?'.preg_quote($prefix, '/').'\[(\d+)px\]/i', function ($matches) use ($prefix) {
            $val = intval($matches[2]);
            $calc = $val / 4;

            return ($matches[1] ?? '').$prefix.$calc;
        }, $content);
    }

    // 3. Specific replacements mentioned
    $replacements = [
        'z-[100]' => 'z-100',
        'tracking-[0.1em]' => 'tracking-widest',
        'bg-white/[0.03]' => 'bg-white/3',
        'dark:bg-white/[0.03]' => 'dark:bg-white/3',
    ];
    $content = str_replace(array_keys($replacements), array_values($replacements), $content);

    if ($content !== $original) {
        file_put_contents($filePath, $content);
        echo "Updated: $filePath\n";
    }
}

function processDirectory($dir)
{
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($files as $file) {
        if ($file->isFile() && in_array($file->getExtension(), ['php'])) {
            replaceInFile($file->getRealPath());
        }
    }
}

processDirectory(__DIR__.'/app');
processDirectory(__DIR__.'/resources');
echo "Done.\n";
