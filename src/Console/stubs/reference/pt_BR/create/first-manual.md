---
description: Monte o manual de um sistema de cobrança, da página inicial à verificação antes de publicar.
order: 2
icon: book-open
---

# Seu primeiro manual

Neste tutorial, você vai escrever o manual de um sistema de cobrança fictício. No final, ele terá uma página inicial e uma seção com duas páginas, ligadas entre si e à aplicação. Se preferir, adapte os exemplos ao seu sistema e siga os mesmos passos.

Antes de começar, [instale o pacote](installation.md) e deixe `/manual` aberto no navegador. A cada passo, salve o arquivo e volte ao navegador: com `APP_DEBUG` ativo, a página se atualiza sozinha.

## 1. Escreva a página inicial

A página inicial é a porta de entrada do manual. Ela deve dizer para quem ele foi feito e por onde começar. Abra `docs/manual/index.md` e substitua o conteúdo por este:

```md
---
description: Como emitir, enviar e cancelar notas.
---

# Manual de cobrança

Para a equipe do financeiro. Se é a sua primeira vez aqui, comece por [Emitir uma nota](notas/emitir-uma-nota.md).
```

O trecho entre as linhas `---` guarda as configurações da página. A `description` aparece logo abaixo do título e nos resultados da busca.

Volte ao navegador. O link *Emitir uma nota* está sublinhado em vermelho porque a página ainda não existe. No topo, um aviso diz o que falta. Esses alertas são só para você: eles aparecem apenas com `APP_DEBUG` ativo.

## 2. Crie a página que falta

Clique no link em vermelho. A tela *Página não encontrada* mostra o comando que cria a página:

```bash
php artisan manual:make notas/emitir-uma-nota
```

Você também pode criar o arquivo no editor ou passar o título, como em `"notas/Emitir uma nota"`, e o comando cuida do nome do arquivo. Ele responde com a URL da página:

```
Manual document created: /app/docs/manual/notas/emitir-uma-nota.md
See it at http://localhost/manual/notas/emitir-uma-nota
```

Repare que a pasta `notas` virou uma seção do menu. Agora abra o arquivo e escreva o conteúdo:

```md
---
description: Do pedido até a nota chegar ao e-mail do cliente.
---

# Emitir uma nota

1. Acesse **Pedidos** e abra o pedido.
2. Clique em **Emitir nota**.
3. Confira o valor total e confirme.

[!WARNING]
Depois de emitida, a nota não pode ser editada. Se houver algum erro, [cancele a nota](cancelar-uma-nota.md) e emita outra.
[/WARNING]

## O botão está desabilitado

Falta o documento do cliente. Preencha-o no cadastro e tente de novo.
```

O texto entre `[!WARNING]` e `[/WARNING]` ganha destaque em uma caixa colorida. Existem [mais quatro tipos de aviso](../write/markdown.md#avisos).

## 3. Crie a segunda página

O aviso que você acabou de escrever tem um link para uma página sobre cancelamento. Crie essa página também:

```bash
php artisan manual:make "notas/Cancelar uma nota"
```

Depois, substitua o conteúdo por este:

```md
---
description: O que acontece com a nota e com o pagamento.
---

# Cancelar uma nota

O cancelamento pode ser feito até 24 horas depois da [emissão](emitir-uma-nota.md).
```

O link em vermelho sumiu e, no fim de cada página, os botões *Anterior* e *Próxima* já incluem a página nova.

## 4. Coloque as páginas em ordem

O menu usa a ordem alfabética, por isso *Cancelar* aparece antes de *Emitir*. Para quem está aprendendo, o contrário faz mais sentido. Para mudar a ordem, comece o nome de cada arquivo com um número e um ponto:

```
docs/manual
├── index.md
└── notas/
    ├── 1.emitir-uma-nota.md
    └── 2.cancelar-uma-nota.md
```

Agora *Emitir* vem primeiro. Os números não aparecem no menu nem na URL, e os links que você já escreveu continuam funcionando.

## 5. Crie uma página para a seção

Por enquanto, clicar em "Notas" só expande e recolhe o menu. Para que a seção tenha uma página própria, crie o arquivo `docs/manual/notas/index.md` apenas com o título:

```md
# Notas
```

Clique em "Notas" no menu. A página mostra um cartão para cada página da seção, com a descrição, e se atualiza sempre que você cria uma nova. Depois, você pode [escrever uma introdução](../organize/sections.md#criar-a-página-da-seção) e [escolher um ícone e uma cor](../organize/sections.md#ícone-e-cor-da-seção).

## 6. Coloque um link para o manual na aplicação

A ajuda funciona melhor quando está no lugar em que a dúvida aparece. Na view Blade da tela de pedidos, crie um link para a página do manual:

```blade
<a href="{{ route('manual.document', 'notas/emitir-uma-nota') }}">Precisa de ajuda?</a>
```

O caminho inverso também é possível: uma página do manual pode ter [links para as telas do sistema](../write/links.md#link-para-uma-tela-da-aplicação).

## 7. Verifique tudo antes de publicar

Por fim, rode o comando que verifica o manual inteiro:

```bash
php artisan manual:build
```

```
Manual build complete: 6 documents scanned, 6 visible, 6 cached pages, 6 search documents.
```

São as suas quatro páginas e as duas da pasta `guia`, criada na instalação. Se houvesse um link quebrado ou uma imagem faltando, o comando mostraria em qual arquivo.

A pasta `guia` traz exemplos de Markdown prontos para copiar. Quando não precisar mais dela, é só apagar.

## E agora?

Você já sabe criar, ordenar e verificar páginas e também ligar uma à outra. O próximo passo depende do seu manual:

- Quer uma página inicial com botões e cartões? Veja os [blocos prontos](../write/blocks.md#montar-a-página-inicial).
- Precisa mostrar as telas do sistema? Adicione [imagens](../write/images.md).
- O número de páginas está crescendo? Organize-as em [seções](../organize/sections.md).
- Quer usar a identidade visual da empresa? Personalize [cores, fontes e logo](../style/appearance.md).
- Está tudo pronto? Siga para o [deploy](../publish/deploy.md).
