---
description: Altere os textos dos botões e das mensagens ou traduza-os para outro idioma.
order: 5
icon: message-square-text
---

# Textos da interface

"Buscar", "Nesta página", "Página não encontrada": esses são os textos da interface do manual, não os das suas páginas. Eles acompanham o idioma da aplicação e já vêm em português do Brasil e em inglês.

## Definir o idioma

Se o manual deve usar um idioma diferente do da aplicação, defina no `.env`:

```env
MANUAL_LOCALE=pt_BR
```

Sem essa linha, vale o `APP_LOCALE` da aplicação.

## Alterar um texto

Publique os arquivos de tradução:

```bash
php artisan vendor:publish --tag=manual-lang
```

Depois, abra `lang/vendor/manual/pt_BR/ui.php` e deixe só os textos que quiser alterar. Neste exemplo, a busca ganha uma pergunta, tanto no botão quanto no campo que ele abre, e os avisos de cuidado, outro título:

```php
return [
    'search_placeholder' => 'Do que você precisa?',
    'search_label' => 'Do que você precisa?',
    'callout_caution' => 'Perigo',
];
```

Os textos que não estiverem no arquivo continuam vindo do pacote, inclusive os que forem criados em versões futuras.

## Traduzir para outro idioma

Com os arquivos publicados, copie a pasta `en` e dê a ela o código do novo idioma, como `es`, `fr` ou `pt_PT`. Depois, traduza os valores:

```php
// lang/vendor/manual/es/ui.php
return [
    'language_name' => 'Español',
    'search_placeholder' => 'Buscar',
    'search_label' => 'Buscar en el manual',
    'next' => 'Siguiente',
    // ...
];
```

O que ainda não foi traduzido aparece em inglês, então você pode ir aos poucos. O `language_name` é o nome exibido no [seletor de idioma](../organize/languages.md#nomes-dos-idiomas) quando o PHP não tem a extensão `intl`.

Isso traduz apenas a interface. Para traduzir também as páginas, veja [Vários idiomas](../organize/languages.md).
