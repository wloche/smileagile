<?php

namespace Core\Twig;

/*
 * This file is part of Twig.
 *
 * (c) 2010-2019 Fabien Potencier
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * @see https://github.com/twigphp/Twig-extensions/blob/master/src/I18nExtension.php
 */

use Twig\Extension\AbstractExtension;
use Core\Twig\TokenParser\TransTokenParser;
use Twig\TwigFilter;

class I18nExtension extends AbstractExtension
{
    public function getTokenParsers()
    {
        return [new TransTokenParser()];
    }

    public function getFilters()
    {
        return [
            new TwigFilter('trans', 'gettext'),
        ];
    }
}