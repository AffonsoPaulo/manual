---
description: Escolha o cabeçalho, a largura da página, os botões e o comportamento de códigos e tabelas largos.
order: 2
icon: panel-left
---

# Layout

As opções desta página ficam em `config/manual.php` e controlam a disposição dos elementos na tela.

## Cabeçalho

Por padrão, o nome do manual fica no topo do menu e a busca, em uma barra acima do conteúdo. Se preferir uma barra única, que ocupa toda a largura da tela, use `bar`:

```php
'header' => 'bar',
```

O padrão é `split`.

## Largura da página

Por padrão, o menu fica encostado na borda da tela e o conteúdo ocupa o espaço restante, até um limite confortável para a leitura. Para centralizar tudo e deixar o texto mais estreito, use `centered`:

```php
'layout' => 'centered',
```

O padrão é `wide`. O leitor pode trocar de um para o outro nos ajustes de leitura, no botão de engrenagem.

## Redes sociais

Para mostrar os seus perfis, informe as URLs em `social`:

```php
'social' => [
    'github' => 'https://github.com/sua-conta',
    'linkedin' => 'https://www.linkedin.com/company/sua-empresa',
],
```

Os ícones aparecem no canto direito da barra do topo, antes do seletor de idioma, na ordem em que foram listados. Os links abrem em outra aba. Em telas pequenas, os ícones vão para o rodapé do menu. Se `social` estiver vazio, nada é exibido.

As redes disponíveis são `github`, `linkedin`, `instagram`, `x`, `youtube` e `facebook`.

Para qualquer outro link, como o de um blog, informe o nome, o ícone e a URL:

```php
'social' => [
    'github' => 'https://github.com/sua-conta',
    [
        'label' => 'Blog',
        'icon' => '@media/blog.svg',
        'url' => 'https://example.com/blog',
    ],
],
```

Em `icon`, informe um arquivo SVG da pasta `_media` ou, sem o `@media/`, um que já esteja em `public/`. Ele é exibido na mesma cor dos outros ícones, tanto no tema claro quanto no escuro. O nome aparece ao passar o mouse e é lido pelos leitores de tela.

Se preferir os ícones ao lado da busca, altere a posição:

```php
'social_position' => 'search',
```

Essa opção só funciona com o cabeçalho `split`.

## Botões da página

Cada página pode ter até três botões. Eles ficam ao lado do texto, abaixo do sumário, e se repetem no fim da página. Escolha quais mostrar em `page_actions`:

```php
'page_actions' => ['markdown', 'link', 'edit'],
```

| Botão | O que faz |
|---|---|
| `markdown` | Copia o conteúdo da página como Markdown |
| `link` | Copia o link da página |
| `edit` | Abre o arquivo para edição. Só aparece se a [URL de edição](../connect/links.md#botão-editar-esta-página) estiver definida |

Por padrão, os três são exibidos. Para não mostrar nenhum, use `[]`. Também é possível [escolher os botões de cada página](../write/page-settings.md#botões-da-página).

## Conteúdo mais largo que a página

Linhas de código e tabelas podem ser mais largas que o texto. Você define o que acontece em cada caso:

```php
'code_overflow' => 'scroll',
'table_overflow' => 'wide',
```

| Valor | O que acontece | Disponível para |
|---|---|---|
| `scroll` | O bloco ganha uma barra de rolagem. É o padrão | Códigos e tabelas |
| `wrap` | A linha é quebrada e continua abaixo | Códigos |
| `wide` | O bloco avança sobre o espaço livre ao lado do texto. Se ainda não couber, ganha uma barra de rolagem | Códigos e tabelas |

Para quebrar as linhas de um único bloco, escreva [`wrap`](../write/markdown.md#blocos-de-código) nele. O leitor também pode ativar e desativar a quebra com um botão no próprio bloco.

## Animações

O menu, a troca de tema e as janelas têm animações curtas. Para desativá-las:

```php
'animations' => false,
```

Quem ativou a opção de reduzir movimento no sistema operacional não vê as animações, independentemente dessa configuração.

## Preferências do leitor

A configuração define como o manual abre pela primeira vez. No topo, cada leitor pode escolher o tema e, no botão de engrenagem, mudar o tamanho do texto e a largura da página. Também dá para esconder o menu e ganhar mais espaço para o texto. As preferências ficam salvas no navegador.

O manual também tem atalhos de teclado:

| Atalho | O que faz |
|---|---|
| `Ctrl + K` ou `/` | Abre a busca. No Mac, `⌘ + K` |
| `Ctrl + Enter` | Na busca, abre o resultado em outra aba. No Mac, `⌘ + Enter` |
| `←` e `→` | Vai para a página anterior ou para a próxima |
| `?` | Mostra a lista de atalhos |
| `Esc` | Fecha o que estiver aberto |

Na lista de atalhos, é possível desativar os que usam uma única tecla.
