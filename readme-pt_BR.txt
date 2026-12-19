=== Plugin Health Check ===
Contributors: michelechesi
Tags: plugins, maintenance, security, updates
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Verifica cada plugin instalado no diretório do WordPress.org e sinaliza plugins fechados, abandonados ou sem manutenção há muito tempo.

== Description ==

A cada verificação, o Plugin Health Check examina todos os plugins instalados e os compara com o diretório do WordPress.org. Ele detecta:

* Plugins removidos do diretório (p. ex., por problemas de segurança ou violações de política)
* Plugins que não recebem atualização há muitos meses
* Plugins testados apenas com uma versão do WordPress claramente mais antiga

Os resultados aparecem diretamente como uma coluna extra na lista normal de plugins e em uma página de relatório própria em **Ferramentas → Plugin Health**. Os limites para “Revisar” e “Ação necessária” podem ser definidos livremente. Após a configuração, o plugin verifica sozinho: a primeira execução começa automaticamente e, depois disso, a verificação roda em segundo plano no intervalo escolhido (diário, semanal ou mensal). As notificações por e-mail quando é necessária uma ação vêm ativadas por padrão e podem ser ajustadas ou desativadas nas configurações.

**Uma observação sobre o valor “Testado até”:** esse valor é mantido pelo próprio autor do plugin e não é verificado por mais ninguém. Um resultado baseado nele é um indício, não uma prova – a data da última atualização geralmente diz mais sobre o quanto um plugin é bem mantido.

== Installation ==

1. Baixe o ZIP atual no [repositório do GitHub](https://github.com/Michele64/wp-plugin-health-check/releases)
2. Envie-o em **Plugins → Adicionar novo → Enviar plugin** ou descompacte-o em `wp-content/plugins/`
3. Ative o plugin

As atualizações são obtidas automaticamente do repositório do GitHub – nenhum servidor de atualização separado é necessário.

== Changelog ==

= 1.5.9 =
* Corrigido: as datas «Última atualização» na lista de plugins e na tabela de relatório agora usam o fuso horário do site (wp_date() em vez de date_i18n()).
* O URL da página de administração agora usa o slug em inglês (tools.php?page=wp-plugin-health-check em vez de plugin-zustandspruefung).
* O antigo Plugin Update Checker v5.7 não utilizado foi removido do repositório (o plugin carrega a v6.x de lib/).
* Comentário de código traduzido para inglês.

= 1.5.8 =
* Adicionadas traduções para espanhol, português (Brasil), holandês, polonês, japonês e chinês (simplificado).

= 1.5.7 =
* O inglês agora é o idioma de origem e o nome exibido é “Plugin Health Check” (alemão, dinamarquês, italiano e francês como traduções); o verificador de atualizações foi atualizado para a 6.x e o popup “Ver detalhes” agora também recorre ao mesmo idioma (p. ex., de_AT mostra o texto em alemão).

= 1.5.6 =
* O verificador de atualizações agora só é carregado no backend, no cron e no WP-CLI; o frontend não carrega mais os arquivos do atualizador a cada requisição.

= 1.5.5 =
* O e-mail de notificação agora também informa WordPress ou PHP desatualizados (status “ação necessária” na tabela “Ambiente”), não apenas plugins críticos. Assim como com os plugins, vale “somente quando há novos resultados”.

= 1.5.4 =
* A página de relatório agora mostra WordPress e PHP como uma tabela “Ambiente” com versão, versão recomendada, status e resultado (fonte: WordPress.org, igual à Saúde do site; sem hosts adicionais).

= 1.5.3 =
* A página de relatório agora mostra a versão do WordPress e do PHP do site ao lado do horário da última verificação.

= 1.5.2 =
* O e-mail de notificação agora também inclui a versão do WordPress e do PHP do site.

= 1.5.1 =
* O link “Página do plugin” (lista de plugins e janela de detalhes) agora aponta para o repositório do GitHub em vez de chesi.net (cabeçalho “Plugin URI”).

As notas de versões anteriores estão no [histórico de commits do GitHub](https://github.com/Michele64/wp-plugin-health-check/commits/main).
