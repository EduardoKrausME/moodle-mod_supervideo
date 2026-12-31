<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * lang file
 *
 * @package   mod_supervideo
 * @copyright 2024 Eduardo Kraus {@link https://eduardokraus.com}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

$string['autoplay'] = 'Reproduzir automaticamente';
$string['autoplay_desc'] = 'Reproduzir automaticamente ao carregar o player';
$string['caption_download'] = 'Baixar transcrição';
$string['caption_follow'] = 'Acompanhar reprodução';
$string['caption_invalid'] = 'Configuração de legendas inválida. Confira as faixas e recarregue o formulário se necessário.';
$string['caption_invalidfile'] = 'Selecione um arquivo WebVTT (.vtt) ou SubRip (.srt) UTF-8 válido (máximo de 5 MiB e 50.000 trechos).';
$string['caption_invalidlanguage'] = 'Informe um código de idioma válido.';
$string['caption_invalidurl'] = 'Informe uma URL HTTPS absoluta sem credenciais embutidas.';
$string['caption_loaderror'] = 'Não foi possível carregar esta faixa. Confira o arquivo ou o acesso ao servidor externo.';
$string['caption_loading'] = 'Carregando legendas…';
$string['caption_more'] = 'Mostrar mais';
$string['caption_noresults'] = 'Nenhum trecho encontrado.';
$string['caption_previous'] = 'Trechos anteriores';
$string['caption_search'] = 'Pesquisar na transcrição';
$string['caption_show'] = 'Exibir legendas';
$string['caption_singledefault'] = 'Apenas uma faixa pode ser padrão.';
$string['caption_transcript'] = 'Transcrição';
$string['captionadd'] = 'Adicionar legenda';
$string['captioncc'] = 'Legendas acessíveis (CC)';
$string['captiondefault'] = 'Faixa padrão';
$string['captiondelete'] = 'Excluir esta faixa ao salvar';
$string['captionfile'] = 'Arquivo WebVTT ou SRT local';
$string['captionheader'] = 'Legendas e transcrição';
$string['captionkind'] = 'Tipo de legenda';
$string['captionlabel'] = 'Nome da legenda';
$string['captionlanguage'] = 'Código de idioma (ex.: en, pt-BR)';
$string['captionnotice'] = 'Configure até 20 faixas para mídia local ou por link, YouTube e Vimeo. Os arquivos locais podem ser WebVTT (.vtt) ou SubRip (.srt, convertido para WebVTT ao salvar); as URLs externas devem ser WebVTT. No YouTube e no Vimeo, o texto é exibido como transcrição abaixo do player. Apenas uma faixa padrão é permitida. As URLs externas são acessadas pelo navegador do usuário.';
$string['captionorder'] = 'Ordem de apresentação';
$string['captionrow'] = 'Legenda {$a}';
$string['captionsource'] = 'Origem da legenda';
$string['captionsubtitles'] = 'Legendas convencionais';
$string['captionurl'] = 'URL HTTPS externa';
$string['completiondetail:completionpercent'] = 'Tem que assistir {$a}% do vídeo';
$string['completionpercent'] = 'Requer porcentagem';
$string['completionpercent_error'] = 'Aceito valores de de 1 à 100';
$string['completionpercent_help'] = 'Definir como concluído quando o aluno visualizar a porcentagem do vídeo definida. Aceito valores de de 1 à 100';
$string['completionpercent_label'] = 'Habilitar:&nbsp;';
$string['controls'] = 'Controles';
$string['controls_captions'] = 'Legendas';
$string['controls_current-time'] = 'Tempo Atual';
$string['controls_desc'] = 'Defina quais controles serão exibidos para uploads ou arquivos.';
$string['controls_duration'] = 'Duração';
$string['controls_fastForward'] = 'Avançar';
$string['controls_fullscreen'] = 'Tela cheia';
$string['controls_mute'] = 'Mudo';
$string['controls_pause'] = 'Pausar';
$string['controls_pip'] = 'Imagem sobre Imagem';
$string['controls_play'] = 'Reproduzir';
$string['controls_progress'] = 'Progresso';
$string['controls_restart'] = 'Reiniciar';
$string['controls_rewind'] = 'Retroceder';
$string['controls_settings'] = 'Configurações';
$string['controls_volume'] = 'Volume';
$string['distractionfreemode'] = 'Modo sem distrações para vídeos';
$string['distractionfreemode_desc'] = 'Esta opção permite que os vídeos sejam exibidos em modo sem distrações, ocultando elementos da interface que possam desviar a atenção, proporcionando uma experiência de visualização mais focada.<br>Se o vídeo for incorporado do Google Drive com tamanhos de PDF/DOC/XLS, ele não será habilitado.';
$string['distractionfreemode_h5p'] = 'Experiência sem distrações para H5P do OttFlix';
$string['distractionfreemode_h5p_desc'] = 'Esta opção permite exibir os H5Ps criados no OttFlix em modo sem distrações, ocultando elementos da interface que possam desviar a atenção e garantindo uma visualização mais limpa e focada.';
$string['dnduploadlabel-mp3'] = 'Adicionar Áudio com o Super Vídeo';
$string['dnduploadlabel-mp4'] = 'Adicionar Vídeo com o Super Vídeo';
$string['dnduploadlabeltext'] = 'Adicionar vídeo com o Super Vídeo';
$string['error_default'] = 'Ocorreu um erro desconhecido.';
$string['error_media_err_aborted'] = 'Você interrompeu a reprodução do vídeo.';
$string['error_media_err_decode'] = 'A reprodução do vídeo foi interrompida devido a um problema de corrupção ou porque o vídeo utilizou recursos que seu navegador não suportou.';
$string['error_media_err_network'] = 'Um erro de rede fez com que o download do vídeo falhasse no meio do processo.';
$string['error_media_err_src_not_supported'] = 'O vídeo não pôde ser carregado, seja porque o servidor ou a rede falharam ou porque o formato não é suportado.';
$string['filenotfound'] = 'Arquivo não localizado!';
$string['freemode_focus'] = 'Foco';
$string['freemode_focusmode'] = 'Modo foco';
$string['grade_approval'] = 'Definir nota para';
$string['grade_approval_0'] = 'Sem notas';
$string['grade_approval_1'] = 'Nota baseada na porcentagem de visualização do vídeo';
$string['hls_auto'] = 'Automático';
$string['hls_error'] = 'Não foi possível reproduzir a transmissão. Verifique o acesso, a conexão e a configuração do servidor de streaming.';
$string['hls_libraryerror'] = 'Não foi possível carregar o player de streaming. Verifique sua conexão e recarregue a atividade.';
$string['hls_live'] = 'Transmissão ao vivo: o progresso percentual não está disponível.';
$string['hls_unknown'] = 'Verificando se a transmissão tem duração fixa. O progresso percentual depende dessa confirmação.';
$string['hls_unsupported'] = 'Este dispositivo não suporta reprodução HLS.';
$string['idnotfound'] = 'Link não reconhecido como Youtube, Google Drive ou Vimeo';
$string['kapture_aborted_upload_ottflix'] = 'O upload para o OttFlix foi cancelado!';
$string['kapture_app_title'] = 'OTTFlix Kapture';
$string['kapture_approve_permission'] = 'Selecione <b><i>Permitir</i></b> quando seu navegador solicitar permissões.';
$string['kapture_camera'] = 'Câmera';
$string['kapture_camera_size'] = 'Tamanho da câmera';
$string['kapture_contact_support_error'] = 'Entre em contato com o suporte e relate o erro';
$string['kapture_countdown'] = 'Contagem regressiva';
$string['kapture_erro_camera_microfone.'] = 'Ocorreu um erro ao solicitar acesso à Câmera e ao Microfone.';
$string['kapture_error'] = 'Erro:';
$string['kapture_error_accessing_camera'] = 'Erro ao acessar a câmera ou capturar a tela';
$string['kapture_finish'] = 'Finalizar';
$string['kapture_finish_recording'] = 'Finalizar gravação';
$string['kapture_fullscreen'] = 'Tela cheia';
$string['kapture_inverter_camera'] = 'Virar câmera';
$string['kapture_layout_1'] = 'Layout 1';
$string['kapture_layout_2'] = 'Layout 2';
$string['kapture_layout_3'] = 'Layout 3';
$string['kapture_layout_4'] = 'Layout 4';
$string['kapture_layout_5'] = 'Layout 5';
$string['kapture_layout_6'] = 'Layout 6';
$string['kapture_layout_cam'] = 'Layout da câmera';
$string['kapture_layout_presentation'] = 'Layout da apresentação';
$string['kapture_loading_documents'] = 'Carregando documentos...';
$string['kapture_logo_title'] = 'Logo';
$string['kapture_microfone'] = 'Microfone';
$string['kapture_none_camera'] = 'Não usar a câmera';
$string['kapture_not_supported_mobile'] = 'Não compatível em dispositivos móveis';
$string['kapture_or'] = 'ou';
$string['kapture_ottflix'] = 'OttFlix';
$string['kapture_ottflix_upload_failure'] = 'Falha no upload para o OttFlix';
$string['kapture_processing'] = 'Processando...';
$string['kapture_requires_camera'] = 'O Kapture precisa de acesso ao seu microfone e à sua câmera.';
$string['kapture_round_camera'] = 'Câmera redonda';
$string['kapture_save_computer'] = 'Salvar no computador';
$string['kapture_save_ottflix'] = 'Enviar para o OttFlix';
$string['kapture_save_recording_ottflix'] = 'Salve sua gravação no OttFlix';
$string['kapture_search_files'] = 'Buscar arquivos';
$string['kapture_select_presentation'] = 'Selecione a apresentação';
$string['kapture_select_slide'] = 'Selecionar slide';
$string['kapture_send_new'] = 'Enviar novo';
$string['kapture_share_audio_system'] = 'Compartilhar áudio do sistema';
$string['kapture_start_recording'] = 'Iniciar gravação';
$string['kapture_start_recording_fullscreen'] = 'Iniciar gravação em tela cheia';
$string['kapture_switched_off'] = 'desativado';
$string['kapture_this_tab'] = 'Esta guia';
$string['kapture_title_too_short'] = 'Título muito curto!';
$string['kapture_upload_completed'] = 'Upload concluído. Aguardando processamento!';
$string['kapture_video_default_title'] = 'Título do vídeo';
$string['kapture_video_title'] = 'Capturar';
$string['kapture_video_title_desc'] = 'Escolha um nome que seja fácil de encontrar depois.';
$string['markers'] = 'Marcadores de vídeo';
$string['markers_add'] = 'Adicionar marcador';
$string['markers_destination'] = 'Destino:';
$string['markers_duplicate'] = 'Tempo de marcador duplicado.';
$string['markers_error'] = 'Confira os tempos e nomes dos marcadores. Os tempos devem ser únicos e podem usar segundos, MM:SS ou HH:MM:SS.';
$string['markers_help'] = 'Use os controles para adicionar o tempo e o nome de cada marcador. Ative a opção de pular quando o aluno puder avançar diretamente daquele marcador para o próximo. O tempo pode ser informado em segundos, MM:SS ou HH:MM:SS, e os marcadores são ordenados automaticamente.';
$string['markers_jump'] = 'Ir para o próximo marcador';
$string['markers_jumperror'] = 'Não foi possível pular para o marcador. Tente novamente.';
$string['markers_label'] = 'Nome do marcador';
$string['markers_nodestination'] = 'Não existe um marcador seguinte.';
$string['markers_remove'] = 'Remover';
$string['markers_skip'] = 'Permitir pular para o próximo marcador';
$string['markers_time'] = 'Tempo';
$string['maxwidth'] = 'Largura Máxima para player de Vídeo';
$string['maxwidth_desc'] = 'Largura máxima, em pixels, que o player de vídeo pode expandir. Valores inferiores a 500 pixels serão considerados.<br>Este valor é completamente ignorado quando o vídeo está no "Modo sem distrações".';
$string['mobile_openbrowser'] = 'Abrir atividade no navegador';
$string['mobile_retry'] = 'Tentar novamente';
$string['mobile_youtubebrowserhelp'] = 'Se a reprodução funcionar no navegador, o Moodle continuará registrando seu progresso de visualização.';
$string['mobile_youtubeembedding'] = 'O proprietário do vídeo não permite a reprodução incorporada.';
$string['mobile_youtubeerror153'] = 'O YouTube não conseguiu reproduzir este vídeo no aplicativo.';
$string['mobile_youtubeinvalid'] = 'O vídeo ou os parâmetros do player do YouTube são inválidos.';
$string['mobile_youtubeloaderror'] = 'Não foi possível carregar o player do YouTube.';
$string['mobile_youtubeplaybackerror'] = 'O YouTube encontrou um erro de reprodução.';
$string['mobile_youtubeunavailable'] = 'Este vídeo está indisponível.';
$string['modulename'] = 'Super Vídeo';
$string['modulename_help'] = 'Este módulo adiciona um Vídeos Youtube, Google Drive ou Vimeo dentro do Moodle.';
$string['modulenameplural'] = 'Super Vídeo';
$string['no_data'] = 'Sem registros';
$string['origem_drive'] = 'Vídeo do Google Drive';
$string['origem_drive_help'] = 'Link para um vídeo armazenado no seu Google Drive. Certifique-se de ajustar as configurações de compartilhamento para permitir o acesso ao vídeo.';
$string['origem_embed'] = 'Incorporação personalizada (iframe)';
$string['origem_embed_help'] = 'Use esta opção para incorporar um player de vídeo personalizado via iframe. Cole a URL completa da página do seu player de incorporação (ex.: https://example.com/embed/player/?src=https://example.com/video.m3u8).';
$string['origem_link'] = 'Link para um Vídeo';
$string['origem_link_help'] = 'Use esta opção para fornecer um URL direto para qualquer fonte de vídeo. Certifique-se de que o link seja válido e acessível.';
$string['origem_name'] = 'Fonte do Vídeo';
$string['origem_ottflix'] = 'Link ou Identificador OttFlix';
$string['origem_ottflix_help'] = 'Use esta opção para vincular a um vídeo disponível no OttFlix. Você pode informar o link ou o identificador do vídeo.';
$string['origem_pandavideo'] = 'Vídeo do Panda Video';
$string['origem_pandavideo_help'] = 'Link para um vídeo armazenado no seu Panda Video.';
$string['origem_upload'] = 'Enviar um Vídeo';
$string['origem_upload_help'] = 'Selecione esta opção para enviar um arquivo de vídeo diretamente do seu dispositivo. Os formatos suportados incluem MP3, MP4, WEBM, M4V, MOV, AAC e M4A.';
$string['origem_vimeo'] = 'Vídeo do Vimeo';
$string['origem_vimeo_help'] = 'Forneça o URL de um vídeo do Vimeo. Certifique-se de que o vídeo seja publicamente acessível e não esteja protegido por senha.';
$string['origem_youtube'] = 'Vídeo do YouTube';
$string['origem_youtube_help'] = 'Insira o URL de um vídeo público do YouTube. Certifique-se de que o vídeo não esteja definido como privado ou restrito.';
$string['ottflix'] = 'Módulo Super Video';
$string['ottflix_ia'] = 'Exibir funcionalidades de IA disponíveis no OttFlix';
$string['ottflix_ia_accordion'] = 'Glossário';
$string['ottflix_ia_advancedtext'] = 'Livro Digital';
$string['ottflix_ia_desc'] = 'Ao selecionar qualquer uma das opções de IA abaixo, o vídeo será exibido no formato <strong>H5P</strong> em sua atividade. Todos os recursos escolhidos serão automaticamente incorporados ao conteúdo H5P.<br>
- Se você habilitar <strong>apenas</strong> o <a target="_blank" href="https://h5p.org/interactive-video" target="_blank" rel="noopener">Vídeo Interativo</a>, o resultado será um simples vídeo interativo H5P.<br>
- Se você habilitar outros itens além do Vídeo Interativo, o conteúdo será exibido no formato <a target="_blank" href="https://h5p.org/content-types/interactive-book" target="_blank" rel="noopener">Livro Interativo</a>, com o Vídeo Interativo como primeiro elemento.';
$string['ottflix_ia_dialogcards'] = 'Flashcards';
$string['ottflix_ia_dragtext'] = 'Jogo Arraste as Palavras';
$string['ottflix_ia_interactivevideo'] = 'Vídeo Interativo';
$string['ottflix_ia_questionset'] = 'Questionários';
$string['ottflix_privacy_desc'] = 'Ao utilizar o player convencional do OttFlix, o SuperVideo envia o nome completo, o e-mail, o identificador do usuário no Moodle, o identificador do módulo do curso e o identificador do vídeo ao serviço configurado para solicitar a reprodução. Verifique o tratamento de dados do serviço e a política de privacidade da sua instituição antes de configurar a integração.';
$string['ottflix_title'] = 'Integração com OttFlix';
$string['ottflix_token'] = 'Token de Acesso OttFlix';
$string['ottflix_token_desc'] = 'Informe o token de acesso do OttFlix para autenticação da requisição.';
$string['ottflix_url'] = 'URL do OttFlix';
$string['ottflix_url_desc'] = 'Informe a URL do OttFlix para integração.';
$string['overview_requiredviewing'] = 'Visualização obrigatória';
$string['pandavideo_title'] = 'Integração com Panda Videos';
$string['pandavideo_title_desc'] = 'Use o Super Vídeo para incorporar vídeos hospedados no Panda Videos e acompanhar o progresso dos alunos no Moodle. Informe o link do vídeo ao criar uma atividade ou instale o <a href="https://moodle.org/plugins/repository_pandavideo" target="_blank" rel="noopener noreferrer">repositório Panda Video</a> para selecionar vídeos diretamente da sua biblioteca. Conheça o Panda Videos em <a href="https://pandavideo.com.br/?ref=mjy1ndz" target="_blank" rel="noopener noreferrer">pandavideo.com.br</a>.';
$string['playersize'] = 'Tamanho do Player';
$string['pluginadministration'] = 'Super Vídeo';
$string['pluginname'] = 'Super Vídeo';
$string['plyr_advertisement'] = 'Anúncio';
$string['plyr_all'] = 'Tudo';
$string['plyr_buffered'] = 'Carregado';
$string['plyr_captions'] = 'Legendas';
$string['plyr_currenttime'] = 'Tempo atual';
$string['plyr_disablecaptions'] = 'Desativar legendas';
$string['plyr_disabled'] = 'Desativado';
$string['plyr_download'] = 'Baixar';
$string['plyr_duration'] = 'Duração';
$string['plyr_enablecaptions'] = 'Ativar legendas';
$string['plyr_enabled'] = 'Ativado';
$string['plyr_end'] = 'Fim';
$string['plyr_enterfullscreen'] = 'Entrar em tela cheia';
$string['plyr_exitfullscreen'] = 'Sair da tela cheia';
$string['plyr_fastforward'] = 'Avançar {seektime} s';
$string['plyr_frametitle'] = 'Player de {title}';
$string['plyr_loop'] = 'Repetição';
$string['plyr_menuback'] = 'Voltar ao menu anterior';
$string['plyr_mute'] = 'Silenciar';
$string['plyr_normal'] = 'Normal';
$string['plyr_pause'] = 'Pausar';
$string['plyr_pip'] = 'Imagem sobre imagem';
$string['plyr_play'] = 'Reproduzir';
$string['plyr_played'] = 'Reproduzido';
$string['plyr_quality'] = 'Qualidade';
$string['plyr_reset'] = 'Redefinir';
$string['plyr_restart'] = 'Reiniciar';
$string['plyr_rewind'] = 'Voltar {seektime} s';
$string['plyr_seek'] = 'Buscar posição';
$string['plyr_seeklabel'] = '{currentTime} de {duration}';
$string['plyr_settings'] = 'Configurações';
$string['plyr_speed'] = 'Velocidade';
$string['plyr_start'] = 'Início';
$string['plyr_unmute'] = 'Ativar som';
$string['plyr_volume'] = 'Volume';
$string['privacy:metadata'] = 'O SuperVideo armazena localmente o progresso de visualização e pode enviar dados pessoais a serviços externos de vídeo, conforme a integração utilizada.';
$string['privacy:metadata:externalcaptions'] = 'URLs externas de legendas configuradas pelo professor podem ser acessadas diretamente pelo navegador do usuário. O controlador não envia identificadores de usuários do Moodle.';
$string['privacy:metadata:externalcaptions:connection'] = 'Metadados normais da conexão, como endereço IP e informações do cliente, podem ficar visíveis para o servidor externo de legendas.';
$string['privacy:metadata:ottflix'] = 'Quando a integração com o OttFlix está configurada e um usuário acessa uma atividade que utiliza seu player de vídeo convencional, o SuperVideo envia os seguintes dados ao serviço configurado para solicitar a reprodução.';
$string['privacy:metadata:ottflix:enrollment'] = 'O identificador do módulo do curso do Moodle associado à atividade de vídeo, não o identificador da matrícula.';
$string['privacy:metadata:ottflix:identifier'] = 'O identificador do conteúdo de vídeo solicitado ao OttFlix.';
$string['privacy:metadata:ottflix:safetyplayer'] = 'O identificador do usuário no Moodle enviado como identificador do usuário no player.';
$string['privacy:metadata:ottflix:student_email'] = 'O endereço de e-mail do usuário que acessa o vídeo.';
$string['privacy:metadata:ottflix:student_name'] = 'O nome completo do usuário que acessa o vídeo.';
$string['privacy:metadata:supervideo_view'] = 'Um registro das interações do usuário com o player de vídeo, incluindo o progresso de visualização.';
$string['privacy:metadata:supervideo_view:cm_id'] = 'O ID do módulo do curso onde o vídeo está disponível.';
$string['privacy:metadata:supervideo_view:currenttime'] = 'O tempo de reprodução atual do vídeo quando a interação foi gravada.';
$string['privacy:metadata:supervideo_view:duration'] = 'Duração total do vídeo em segundos.';
$string['privacy:metadata:supervideo_view:map'] = 'Um mapa da interação do usuário com o vídeo, incluindo pausas, repetições e pulos.';
$string['privacy:metadata:supervideo_view:percent'] = 'A porcentagem do vídeo assistido pelo usuário.';
$string['privacy:metadata:supervideo_view:progresssecret'] = 'Segredo aleatório do servidor utilizado para validar a chave de progresso da visualização.';
$string['privacy:metadata:supervideo_view:progressstate'] = 'Relógio de reprodução do servidor, limite de tempo e identificadores dos lotes processados recentemente.';
$string['privacy:metadata:supervideo_view:timecreated'] = 'Data e hora em que o registro de interação de vídeo foi criado.';
$string['privacy:metadata:supervideo_view:timemodified'] = 'Data e hora em que o registro de interação de vídeo foi modificado pela última vez.';
$string['privacy:metadata:supervideo_view:user_id'] = 'O ID do usuário que interagiu com o vídeo.';
$string['privacy:progress'] = 'Progresso da visualização do vídeo';
$string['progressinterval'] = 'Intervalo de envio do progresso';
$string['progressinterval_desc'] = 'O progresso é enviado sempre que o vídeo é pausado, reproduzido ou finalizado, e a cada N segundos durante a reprodução, conforme o intervalo selecionado. O player guardará o progresso e enviará tudo de uma vez.';
$string['progressinterval_seconds'] = '{$a} segundos';
$string['record_kapture'] = 'Grave seu vídeo com Kapture';
$string['report'] = 'Relatório';
$string['report_all'] = 'Todos as visualizações deste aluno';
$string['report_assistiu'] = 'Assistiu quando';
$string['report_comecou'] = 'Começou a assistir quando';
$string['report_duracao'] = 'Duração do Vídeo';
$string['report_email'] = 'E-mail';
$string['report_filename'] = 'Visualização de vídeos do Plugin Super vídeo - {$a}';
$string['report_filename_geral'] = 'Geral';
$string['report_map'] = 'Ver mapa';
$string['report_nome'] = 'Nome Completo';
$string['report_porcentagem'] = 'Porcentagem visto';
$string['report_tempo'] = 'Tempo assistido';
$string['report_terminou'] = 'Terminou de assistir quando';
$string['report_title'] = 'Relatório';
$string['report_userid'] = 'User ID';
$string['report_visualizacoes'] = 'Visualizações';
$string['repository_ottflix_disable'] = 'O repositório OttFlix está instalado, mas não habilitado. <a href="{$a}/admin/repository.php">Clique aqui para habilitá-lo</a> e facilitar a organização de seus vídeos e arquivos.';
$string['repository_ottflix_notinstall'] = 'O repositório OttFlix não está instalado. Recomendamos <a href="https://moodle.org/plugins/repository_ottflix">clicar aqui</a> para instalá-lo e simplificar o acesso e a organização de seus vídeos e arquivos.';
$string['repository_pandavideo_disable'] = 'O repositório Panda Video está instalado, mas não habilitado. <a href="{$a}/admin/repository.php">Clique aqui para habilitá-lo</a> e otimizar o uso de seus vídeos.';
$string['repository_pandavideo_notinstall'] = 'O repositório Panda Video não está instalado. Recomendamos <a href="https://moodle.org/plugins/repository_pandavideo">clicar aqui</a> para instalá-lo e facilitar a localização e o uso de seus vídeos.';
$string['resetviews'] = 'Excluir todo o histórico de visualização do Super Vídeo';
$string['settings_obrigatorio_desmarcado'] = 'Será desativado para todos e não há como editar no FORM';
$string['settings_obrigatorio_marcado'] = 'Será ativado para todos e não há como editar no FORM';
$string['settings_opcional_desmarcado'] = 'No FORM aparecerá desativado e o professor poderá ativar ou desativar';
$string['settings_opcional_marcado'] = 'No FORM aparecerá ativado e o professor poderá ativar ou desativar';
$string['showcontrols'] = 'Exibir controles';
$string['showcontrols_desc'] = 'Mostrar controles do player';
$string['showmap'] = 'Mostrar mapa';
$string['showmap_desc'] = 'Se marcado, mostrar o mapa após o player de vídeo!';
$string['sourceurl_invalid'] = 'O valor informado não corresponde à origem de vídeo selecionada.';
$string['speed'] = 'Controle de velocidade';
$string['speed_0_5'] = 'Velocidade 0,5x';
$string['speed_0_75'] = 'Velocidade 0,75x';
$string['speed_1'] = 'Velocidade normal';
$string['speed_1_25'] = 'Velocidade 1,25x';
$string['speed_1_5'] = 'Velocidade 1,5x';
$string['speed_1_75'] = 'Velocidade 1,75x';
$string['speed_2'] = 'Velocidade 2x';
$string['speed_4'] = 'Velocidade 4x';
$string['speed_desc'] = 'Defina quais opções de velocidade serão exibidas no player';
$string['supervideo:addinstance'] = 'Crie novas atividades com Vídeo';
$string['supervideo:view'] = 'Ver e interagir com o vídeo';
$string['supervideo:view_report'] = 'Ver relatórios do SuperVideo';
$string['transcriptdownload'] = 'Oferecer download da transcrição';
$string['transcriptenabled'] = 'Habilitar transcrição interativa';
$string['videofile'] = 'Ou selecione um arquivo MP3, MP4 ou WebM';
$string['videofile_help'] = 'Você pode fazer upload de um arquivo MP3 ou MP4, hospeda-lo na MoodleData e mostrar no player do Super Vídeo';
$string['videourl_error'] = 'URL do Super Vídeo';
$string['videourl_help'] = '<h4>Youtube</h4>
<div>Adicione uma URL do Youtube que voc&ecirc; deseja adicionar ao curso:</div>
<div><strong>Ex:</strong> https://www.youtube.com/watch?v=SNhUMChfolc</div>
<div><strong>Ex:</strong> https://youtu.be/kwjhXQUpyvA</div>
<h4>Google Drive</h4>
<div>No Google Drive, clique em compartilhar v&iacute;deo e defina as permiss&otilde;es e cole o link aqui.</div>
<h4>Vimeo</h4>
<div>Adicione uma URL do Vimeo que voc&ecirc; deseja adicionar ao curso:</div>
<div><strong>Ex:</strong> https://vimeo.com/300138942</div>
<h4>Vídeo ou áudio externo</h4>
<div>Adicione a URL de um vídeo hospedado em seu próprio servidor:</div>
<div><strong>Ex:</strong> https://host.com.br/file/video.mp4</div>
<div><strong>Ex:</strong> https://host.com.br/file/video.mp3</div>';
$string['your_map_view'] = 'Seu mapa de visualização:';
