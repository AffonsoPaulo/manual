---
description: Mostre as telas do sistema com imagens e vídeos, legendas, zoom e versões para o tema escuro.
order: 3
icon: image
---

# Imagens e vídeos

Uma captura de tela costuma explicar melhor do que um parágrafo inteiro, e um vídeo curto mostra o que uma imagem parada não consegue. Os exemplos desta página usam telas deste próprio manual.

## Adicionar uma imagem

Salve o arquivo na pasta `_media`, na raiz do manual. Ela guarda as imagens e os vídeos. Se quiser, crie subpastas:

```
docs/manual/
└── _media/
    ├── busca.webp
    ├── como-buscar.mp4
    ├── configuracao.webp
    ├── pagina-inicial.webp
    └── icones/
        └── engrenagem.svg
```

Depois, use `@media/` seguido do caminho dentro dessa pasta. Funciona em qualquer página e também no [logo](../style/appearance.md#logo) e nos [ícones das redes sociais](../style/layout.md#redes-sociais):

```md
![Página inicial do manual, com o menu à esquerda e os cartões das seções](@media/pagina-inicial.webp)
```

![Página inicial do manual, com o menu à esquerda e os cartões das seções](@media/pagina-inicial.webp)

O texto entre colchetes é a descrição da imagem. Ele é lido pelos leitores de tela e aparece se a imagem não carregar, então descreva o que importa nela, e não apenas "captura de tela".

Caminhos relativos, como `../_media/busca.webp`, também são aceitos e têm a vantagem de aparecer no editor e no GitHub, mas quebram se a página mudar de pasta.

[!TIP]
Se o nome do arquivo tiver espaços, coloque o caminho entre `<` e `>`: `![Busca](<@media/janela de busca.webp>)`.
[/TIP]

### Imagens de outros lugares

Também funcionam o endereço de uma imagem em outro site e o caminho de um arquivo da pasta `public` da aplicação, que começa com uma barra:

```md
![Painel de vendas](https://example.com/painel.png)

![Logo da empresa](/img/logo.png)
```

## Legenda

Escreva a legenda entre aspas, depois do caminho:

```md
![Janela de busca com os resultados para "imagem"](@media/busca.webp "Para abrir a busca, pressione Ctrl + K")
```

![Janela de busca com os resultados para "imagem"](@media/busca.webp "Para abrir a busca, pressione Ctrl + K")

A legenda aparece abaixo da imagem. Isso só vale para imagens que estão sozinhas no parágrafo.

## Ícones no meio do texto

Uma imagem escrita dentro de uma frase acompanha o texto. É útil para mostrar o ícone em que o usuário deve clicar:

```md
Clique em ![engrenagem](@media/icones/engrenagem.svg) para mudar o tamanho do texto.
```

Clique em ![engrenagem](@media/icones/engrenagem.svg) para mudar o tamanho do texto.

## Zoom

Se a imagem é grande e tem detalhes importantes, transforme-a em um link para ela mesma. Ao clicar, o leitor vê a imagem ampliada:

```md
[![Página de configuração, com as tabelas de opções](@media/configuracao.webp "Clique para ampliar")](@media/configuracao.webp)
```

[![Página de configuração, com as tabelas de opções](@media/configuracao.webp "Clique para ampliar")](@media/configuracao.webp)

## Imagens para o tema escuro

Uma captura clara chama atenção demais em uma página escura. Para usar outra imagem no tema escuro, salve-a na mesma pasta, com o mesmo nome e `.dark` antes da extensão:

```
docs/manual/
└── _media/
    ├── pagina-inicial.webp          tema claro
    └── pagina-inicial.dark.webp     tema escuro
```

Na página, nada muda. Continue escrevendo o nome da imagem clara:

```md
![Página inicial do manual](@media/pagina-inicial.webp)
```

![Página inicial do manual](@media/pagina-inicial.webp)

Clique no botão de tema, no topo da página, e veja a imagem mudar junto. Sem a versão escura, a mesma imagem aparece nos dois temas.

O recurso também vale para ícones no meio do texto, imagens com zoom e [imagens dos cartões](page-settings.md#ícone-ou-imagem-do-cartão). Na impressão, é usada sempre a versão clara.

[!TIP]
Você não precisa de duas versões de tudo. Priorize as capturas de tela e os desenhos com traço escuro e fundo transparente, que somem no tema escuro. Fotos funcionam bem nos dois.
[/TIP]

### Imagens de outro site ou com outro nome

Quando a imagem está em outro site, indique a versão escura depois de `#dark=`:

```md
![Painel de vendas](https://cdn.exemplo.com/painel.png#dark=painel.dark.png "Vendas do mês")
```

O caminho parte da pasta da imagem clara. Se a escura estiver em outro lugar, escreva o endereço completo:

```md
![Painel de vendas](https://cdn.exemplo.com/painel.png#dark=https://outro.exemplo.com/escuro.png)
```

O `#dark=` também funciona com `@media/`, para quando a versão escura tem outro nome ou está em outra pasta. Ele tem prioridade sobre o arquivo `.dark`. No GitHub e no editor, aparece a imagem clara.

## Vídeos

Um vídeo é escrito como uma imagem, com descrição e legenda, e fica na mesma pasta `_media`:

```md
![Como encontrar uma página pela busca](@media/como-buscar.mp4 "Pressione Ctrl + K e digite")
```

![Como encontrar uma página pela busca](@media/como-buscar.mp4 "Pressione Ctrl + K e digite")

Deixe o vídeo sozinho no parágrafo, com uma linha em branco antes e depois. No meio de uma frase, ele vira um link. A legenda é opcional, mas a descrição não: é ela que diz o que o vídeo mostra para quem usa leitor de tela.

[!TIP]
Grave uma tarefa por vídeo, com menos de um minuto, e escreva os passos no texto também. Quem está com pressa prefere ler, e a busca só encontra o que está escrito.
[/TIP]

### YouTube e Vimeo

Cole o endereço do vídeo, o mesmo da barra do navegador:

```md
![Como emitir uma nota](https://www.youtube.com/watch?v=…)
```

Para começar em um ponto do vídeo do YouTube, acrescente o tempo ao endereço, como em `&t=1m30s`. Tanto nele quanto no Vimeo, o player é o do próprio site.

[!NOTE]
Se a sua aplicação define uma *Content Security Policy*, libere `https://www.youtube-nocookie.com` e `https://player.vimeo.com` em `frame-src`.
[/NOTE]

### Vídeos de outros lugares

Também funcionam o endereço completo de um arquivo de vídeo em outro site e o caminho de um arquivo da pasta `public` da aplicação, como `/videos/emitir.mp4`. Vídeos grandes ficam melhor fora do repositório, em um desses lugares ou no YouTube e no Vimeo.

### Legendas no vídeo

Com legendas, quem não ouve ou assiste sem som também acompanha o vídeo. Salve um arquivo `.vtt` com o mesmo nome do vídeo, na mesma pasta:

```
docs/manual/
└── _media/
    ├── como-buscar.mp4
    └── como-buscar.vtt
```

O arquivo começa com `WEBVTT`. Depois vem cada fala, com o início e o fim em minutos, segundos e milésimos:

```
WEBVTT

00:00.000 --> 00:01.000
Pressione Ctrl + K em qualquer página.

00:01.000 --> 00:02.200
A janela de busca abre com sugestões.
```

A página não muda, e o player ganha um botão para mostrar as legendas. Experimente no [vídeo acima](#vídeos). A escolha do leitor vale para todos os vídeos do manual.

As legendas funcionam nos vídeos da pasta `_media`. Se você já as tem em `.srt`, converta para `.vtt`. Muitos editores de vídeo exportam nos dois formatos.

### Controles do vídeo

O player segue as cores do manual e vem com todos os controles. Para esconder algum, tire-o da lista `video_controls`, no `config/manual.php`. Assim, por exemplo, ficam de fora o download e o picture-in-picture:

```php
'video_controls' => ['skip', 'volume', 'subtitles', 'speed', 'fullscreen'],
```

| Valor | Controle |
|---|---|
| `'skip'` | Botões que voltam e avançam 5 segundos. As setas do teclado fazem o mesmo e continuam funcionando sem eles |
| `'volume'` | Som e volume |
| `'subtitles'` | Botão das [legendas](#legendas-no-vídeo), nos vídeos que têm legendas |
| `'speed'` | Velocidade, na engrenagem |
| `'download'` | Baixar o vídeo, na engrenagem |
| `'pip'` | Picture-in-picture, na engrenagem: o vídeo continua em uma janela pequena, sobre as outras. Só aparece nos navegadores que têm esse recurso |
| `'fullscreen'` | Tela cheia |

Com uma lista vazia, ficam só o *play* e a linha do tempo. A lista não vale para vídeos do YouTube e do Vimeo.

[!NOTE]
Esconder o download não protege o vídeo: quem consegue assistir também consegue salvar o arquivo pelo navegador.
[/NOTE]

## Uma versão para cada idioma

Em manuais com [vários idiomas](../organize/languages.md), as imagens e os vídeos da pasta `_media` da raiz aparecem em todos. Se um deles tem texto ou narração, salve a versão traduzida com o mesmo nome, na pasta `_media` do idioma:

```
docs/manual/
├── _media/
│   ├── busca.webp           todos os idiomas
│   └── como-buscar.mp4      todos os idiomas
├── es/
│   └── _media/
│       ├── busca.webp       só espanhol
│       └── como-buscar.mp4  só espanhol
└── pt_BR/
```

Nas páginas, o endereço é o mesmo em todos os idiomas. Quem lê em espanhol vê a versão de `es/_media`, e os outros, a da raiz:

```md
![Cómo encontrar una página](@media/como-buscar.mp4 "Pulsa Ctrl + K y escribe")
```

A descrição e a legenda ficam na página, então são traduzidas com ela. Os botões do player seguem o idioma da [interface](../style/texts.md).

Se só as legendas mudam, o vídeo pode ser o mesmo: deixe-o na raiz e coloque as traduzidas na pasta do idioma, como `es/_media/como-buscar.vtt`.

Para um vídeo do YouTube ou do Vimeo, use em cada página o endereço do vídeo naquele idioma.

## Formatos aceitos

- **Imagens:** `jpg`, `jpeg`, `png`, `gif`, `webp`, `avif`, `svg` e `ico`
- **Vídeos:** `mp4`, `webm`, `ogv`, `mov` e `m4v`. O `mp4` é o que funciona em mais navegadores

Para restringir os formatos, altere a [lista de extensões](../options/configuration.md#imagens-e-vídeos).

Todos os que podem abrir o manual veem as imagens e os vídeos. Para restringir alguns, [crie uma regra](../connect/access.md#restringir-arquivos-imagens-e-vídeos).

## Encontrar imagens e vídeos que faltam

O `manual:build` avisa quando uma página usa uma imagem ou um vídeo que não existe:

```
write/images.md: missing image in line 14: @media/Busca.webp. Did you mean "@media/busca.webp"?
```

Ele também avisa se a imagem indicada em `#dark=` não existir na pasta do manual ou se houver um arquivo `.dark` sem a versão clara. Imagens de outros sites não são verificadas.

[!WARNING]
Atenção às maiúsculas e minúsculas. No Windows, `Login.PNG` e `login.png` são o mesmo arquivo. No Linux, sistema da maioria dos servidores, não. O `manual:build` aponta essa diferença antes que ela chegue à produção.
[/WARNING]
