# TechOS Pro

Sistema de gestão de ordens de serviço para assistências técnicas, implementado em PHP puro (PHP 8+) com SQLite via PDO. Não requer MySQL nem serviços externos para persistência. A interface utiliza Tailwind CSS via CDN.

## Requisitos

- PHP 8.0 ou superior
- Extensões `pdo` e `pdo_sqlite` habilitadas
- Navegador moderno
- Conexão com a internet para carregar Tailwind CSS, Lucide e a fonte DM Sans por CDN (o backend e o banco continuam locais)

## Executar

A partir desta pasta, inicie o servidor embutido do PHP:

```bash
php -S 127.0.0.1:8000
```

Abra `http://127.0.0.1:8000`. Na tela de entrada, clique em **Entrar em Modo Demonstração (1 Clique)**. O arquivo `data/techos.sqlite` e as tabelas serão criados automaticamente no primeiro acesso; a primeira execução também inclui 8 OS fictícias e um catálogo de peças. Não há credenciais a configurar para a demonstração.

O servidor embutido destina-se a desenvolvimento e avaliação local. Para acesso em rede/produção, use um servidor web configurado corretamente, HTTPS, permissões de arquivo restritas e medidas de segurança apropriadas.

## O que inclui

- Dashboard com faturamento mensal, aparelhos em bancada, prontos para retirada, lucro líquido e contagem/gráfico simples de status.
- CRUD de OS, pesquisa, atualização de status em um clique e confirmação antes de excluir.
- Comprovante imprimível, mensagem de WhatsApp pré-preenchida e página “Sobre a Arquitetura”.
- Proteção CSRF para ações POST e consultas parametrizadas.

## Observações importantes

O login de demonstração é propositalmente aberto e não constitui autenticação real. A senha/padrão de desbloqueio é dado extremamente sensível; o formulário demonstra o campo solicitado, mas a aplicação não oferece criptografia de campo, contas, perfis de acesso ou trilha de auditoria. **Não use dados reais nem publique como sistema de produção sem implementar autenticação e autorização, proteção/eliminação das credenciais, HTTPS, backups, política de retenção e adequação à LGPD.**

A garantia de 90 dias exibida no recibo é texto demonstrativo e deve ser validada conforme a legislação e a política efetiva da assistência. A métrica mensal considera apenas OS com status Entregue, no mês de abertura da ordem, e lucro como valor final menos custo da peça; adapte a regra financeira ao seu negócio.


## Atualização: recibo e WhatsApp por OS

Na lista de Ordens de Serviço, cada linha tem agora os botões **Recibo** e **WhatsApp**. O primeiro abre `recibo.php?id=...`, com layout limpo, comando de impressão, número da OS, dados do cliente/equipamento, defeito, valor, data, espaço para assinatura e termo demonstrativo de garantia de 90 dias. O botão WhatsApp remove caracteres não numéricos do telefone e abre `wa.me` com a mensagem pronta; o envio é confirmado pelo operador no WhatsApp.

O ZIP atualizado inclui o código e este guia, mas **não contém `data/techos.sqlite`**. Ao copiar os arquivos para uma instalação que já possui banco de dados, mantenha a pasta `data` e o arquivo `techos.sqlite` da hospedagem; os dados existentes não devem ser substituídos.


## Estoque e indicadores ao vivo

A página **Estoque de Peças** permite cadastrar, editar e remover peças com SKU, saldo e custo unitário, além de registrar entradas e saídas por ajuste (saída com quantidade negativa; o saldo não pode ficar abaixo de zero). O painel exibe unidades disponíveis, valor do saldo a custo e alerta para itens com 3 unidades ou menos. A implementação usa a tabela `parts` já existente e preserva o arquivo `data/techos.sqlite`; não exige migração ou substituição de banco.

Os valores financeiros do dashboard são calculados a partir das OS marcadas como **Entregue** no mês corrente, usando valor final menos custo de peça registrado na OS. O endpoint autenticado de métricas consulta o SQLite e atualiza os indicadores no navegador a cada 15 segundos. O custo por OS continua informado no formulário da OS; o custo unitário do catálogo é usado no cálculo do valor total em estoque.

O banner visual é opcional e está em `assets/soft-tech-orb.jpg`; se removido, o sistema permanece funcional, embora o banner fique sem a arte de fundo.
