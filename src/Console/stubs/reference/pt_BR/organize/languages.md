---
description: Ofereça o manual em mais de um idioma e traduza as páginas aos poucos.
order: 3
icon: languages
---

# Vários idiomas

O mesmo manual pode ter versões em vários idiomas. Cada pessoa vê o conteúdo no seu, sem mudar de URL, e pode trocar de idioma pelo seletor no topo. Você não precisa traduzir tudo para começar.

Se a ideia é mudar só o idioma dos botões e das mensagens, e não o das páginas, veja [Textos da interface](../style/texts.md).

## Adicionar um idioma

Vamos supor que o seu manual está em português e você quer oferecer uma versão em espanhol.

### 1. Liste os idiomas

Em [`config/manual.php`](../options/configuration.md#criar-o-arquivo-de-configuração), informe os idiomas. O primeiro da lista é o principal, usado quando o idioma do leitor não está disponível:

```php
'languages' => ['pt_BR', 'es'],
```

### 2. Separe as páginas por pasta

Crie uma pasta para cada idioma, com o mesmo código usado na lista, e mova todo o conteúdo atual para `pt_BR`. As pastas que começam com `_`, como `_media` e `_includes`, continuam onde estão:

```
docs/manual
├── _media/                  imagens e vídeos de todos os idiomas
├── pt_BR/
│   ├── index.md
│   └── primeiros-passos.md
└── es/
```

A partir daí, páginas fora dessas pastas são ignoradas.

### 3. Traduza a primeira página

Copie `pt_BR/primeiros-passos.md` para `es/primeiros-passos.md` e traduza o texto. **Mantenha o nome do arquivo** e, se houver, o `slug` ou a `url`: a tradução é encontrada pela URL, que precisa ser a mesma. Se a página tiver uma [`key`](../write/page-settings.md#identificador-fixo), mantenha-a também.

Se preferir começar com uma página vazia, repita o caminho e informe o título traduzido. O comando copia do original o que precisa continuar igual, como o `slug`, a `key` e o ícone:

```bash
php artisan manual:make primeiros-passos --language es --title "Primeros pasos"
```

Para criar uma página nova em todos os idiomas de uma vez, use `all`. Se ela já existir em algum deles, ali nada muda:

```bash
php artisan manual:make notas/emitir --language all
```

Abra `/manual/primeiros-passos`. No topo, ao lado do botão de tema, agora há um seletor de idioma. Escolha *Español*: o conteúdo muda e a URL continua a mesma.

### 4. Traduza a interface

Os botões e as mensagens do manual já vêm em português do Brasil e em inglês. Para o espanhol, você precisa [traduzir a interface](../style/texts.md#traduzir-para-outro-idioma). Até lá, esses textos aparecem em inglês.

### 5. Veja o que falta traduzir

O `manual:build` lista as páginas sem tradução. Isso é só um aviso e não faz o comando falhar:

```bash
php artisan manual:build
```

```
Not translated to "es": pt_BR/clientes/cadastrar-um-cliente.md
```

[!TIP]
Em um manual novo, defina `languages` antes de rodar o `manual:init`. Assim, as primeiras páginas já são criadas na pasta de cada idioma. Depois, use `manual:make "Primeiros passos" --language pt_BR` para escolher o idioma da página.
[/TIP]

## Publicar sem ter tudo traduzido

Uma página sem tradução abre em um idioma em que ela existe, com o menu e a busca nesse mesmo idioma. Os links para ela funcionam normalmente, inclusive com `doc()` e `doc_public()`. Assim que você criar a tradução, esses links passam a abri-la.

## Capturas de tela por idioma

As imagens e os vídeos de `_media` valem para todos os idiomas. Se um deles tiver texto, coloque a versão traduzida na pasta do idioma, com o mesmo nome:

```
docs/manual
├── _media/login.png         todos os idiomas
└── es/_media/login.png      só espanhol
```

Nas páginas, nada muda: você continua escrevendo `@media/login.png`, e cada idioma mostra a sua versão. Os [arquivos para baixar](../write/files.md), na pasta `_files`, seguem a mesma regra.

Se a imagem tiver uma [versão para o tema escuro](../write/images.md#imagens-para-o-tema-escuro), traduza as duas. Quando só a clara existe na pasta do idioma, ela é usada nos dois temas, para que a captura não mude de idioma junto com o tema.

## Como o idioma é escolhido

Quando alguém abre o manual, a escolha segue esta ordem:

1. O idioma que a pessoa escolheu no seletor.
2. O idioma da aplicação: o `APP_LOCALE` ou o que foi definido com `App::setLocale()`.
3. O primeiro idioma da lista `languages`.

Variações regionais também são reconhecidas: quem usa `es_MX` vê a versão `es`. Para que o manual abra em um idioma diferente do da aplicação, defina `MANUAL_LOCALE=es` no `.env`.

Ao trocar de idioma, a pessoa continua na mesma página. Se ela ainda não foi traduzida, o manual abre a página inicial.

## Nomes dos idiomas

Com a extensão `intl` do PHP, cada idioma aparece com o próprio nome, como *Español*. O país só é exibido quando há duas variações, como *Português (Brasil)* e *Português (Portugal)*. Sem a extensão, o idioma aparece pelo código, como `es`, a menos que a [interface esteja traduzida](../style/texts.md#traduzir-para-outro-idioma) para ele.

Para definir os nomes você mesmo, informe-os na lista:

```php
'languages' => ['pt_BR' => 'Português', 'es' => 'Español (Latinoamérica)'],
```

## Usar o seletor de idioma da aplicação

Se a sua aplicação já tem um seletor de idioma, desative o do manual para não ter dois:

```php
'language_switcher' => false,
```

O manual passa a seguir o idioma da aplicação e ignora escolhas anteriores. Se o idioma é definido por um middleware seu, inclua-o também no manual, depois do `web`:

```php
'middleware' => ['web', App\Http\Middleware\SetLocale::class],
```

## Códigos de idioma

Os códigos seguem a ISO 15897, o mesmo padrão do Laravel: `es` para o idioma e `pt_BR` ou `en_GB` quando a região importa. A configuração também aceita `pt-br`, mas a pasta precisa se chamar `pt_BR`. Se o nome estiver diferente, o `manual:build` informa o correto.
