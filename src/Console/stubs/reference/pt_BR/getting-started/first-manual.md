---
title: Seu primeiro manual
description: Monte o pequeno manual de um sistema de cobrança, da primeira página à conferência antes de publicar.
order: 2
key: getting-started.first-manual
---

# Seu primeiro manual

Este tutorial monta o manual de um sistema de cobrança. No fim, você terá uma seção com duas páginas, ligadas entre si e à aplicação. O pacote precisa estar [instalado](installation.md).

## 1. Escreva a página inicial

Abra `docs/manual/index.md`, a primeira página que as pessoas veem, e troque o conteúdo:

```md
---
description: Como emitir, enviar e cancelar notas.
---

# Manual de cobrança

Para a equipe financeira. Se é a sua primeira vez aqui, comece por [Emitir uma nota](notas/emitir-uma-nota.md).
```

Salve e recarregue `/manual`. O link aparece sublinhado em vermelho porque a página ainda não existe. Esse aviso só aparece com `APP_DEBUG` ligado.

A pasta `guia` veio com as páginas iniciais. `guia/como-escrever.md` tem exemplos para copiar: deixe a pasta enquanto aprende e apague depois.

## 2. Crie uma página

```bash
php artisan manual:make "notas/Emitir uma nota"
```

```
Manual document created: /app/docs/manual/notas/emitir-uma-nota.md
See it at http://localhost/manual/notas/emitir-uma-nota
```

O comando transforma o título em nome de arquivo e `notas` em uma seção do menu. Criar o arquivo à mão também funciona. Agora escreva a página:

```md
---
description: Do pedido à nota na caixa de entrada do cliente.
---

# Emitir uma nota

1. Abra **Pedidos** e escolha o pedido.
2. Selecione **Emitir nota**.
3. Confira o total e confirme.

> [!WARNING]
> Uma nota emitida não pode ser editada. Se algo estiver errado, [cancele](cancelar-uma-nota.md) e emita outra.

## Quando o botão está desativado

O pedido está sem o documento do cliente. Inclua no cadastro e tente de novo.
```

## 3. Crie a segunda página

```bash
php artisan manual:make "notas/Cancelar uma nota"
```

```md
---
description: O que acontece com a nota e com o pagamento.
---

# Cancelar uma nota

Você pode cancelar uma nota até 24 horas depois de [emitir](emitir-uma-nota.md).
```

Os links em vermelho estão resolvidos.

## 4. Coloque as páginas em ordem

O menu é alfabético, então *Cancelar* vem antes de *Emitir*. Comece o nome dos arquivos com dois dígitos:

```
docs/manual
├── index.md
└── notas/
    ├── 01-emitir-uma-nota.md
    └── 02-cancelar-uma-nota.md
```

Os números não aparecem no menu nem nos endereços, e os links que você escreveu continuam funcionando.

## 5. Dê uma página à seção

Crie `docs/manual/notas/index.md` só com um título:

```md
# Notas
```

A seção agora tem uma página própria, que lista as outras com as descrições.

## 6. Ligue a aplicação ao manual

Em qualquer view Blade, crie um link para a página que explica a tela:

```blade
<a href="{{ route('manual.document', 'notas/emitir-uma-nota') }}">Precisa de ajuda?</a>
```

No sentido contrário, [crie um link do manual para uma tela](../writing/links.md#para-uma-tela-do-sistema) com o nome da rota.

## 7. Confira antes de publicar

```bash
php artisan manual:build
```

O comando lista links quebrados e imagens que faltam, e falha se uma página for inválida. Inclua no seu [deploy](../production/deploy.md).

## Para onde ir agora

- [Organizar as páginas](../writing/organizing.md), quando o manual crescer.
- [Imagens](../writing/images.md), para incluir capturas de tela.
- [Aparência](../customizing/appearance.md), para usar suas cores e seu logo.
