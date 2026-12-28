---
title: Textos da interface
description: Mude os botões e as mensagens do manual ou traduza para outro idioma.
order: 3
key: customizing.texts
---

# Textos da interface

Os botões e as mensagens seguem o idioma da aplicação, em português do Brasil ou inglês. Para fixar um idioma, qualquer que seja o da aplicação, defina no `.env`:

```env
MANUAL_LOCALE=pt_BR
```

## Mudar um texto

```bash
php artisan vendor:publish --tag=manual-lang
```

Edite `lang/vendor/manual/pt_BR/ui.php` e deixe só o que você mudar. Os outros textos continuam vindo do pacote:

```php
return [
    'search_placeholder' => 'Do que você precisa?',
];
```

## Incluir um idioma

Depois de publicar, copie a pasta `en` com o nome do idioma, na ISO 15897 como no resto do Laravel: `es`, `fr`, `pt_PT`. Depois traduza os valores de `lang/vendor/manual/es/ui.php`.

Os textos que faltarem aparecem em inglês. `language_name` é o nome do idioma no [menu de idiomas](../writing/languages.md#o-menu-de-idiomas), usado quando o servidor não tem a extensão `intl`.

Isso muda só a interface. Para escrever as páginas em mais de um idioma, veja [Vários idiomas](../writing/languages.md).
