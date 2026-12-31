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
$string['autoplay_desc'] = 'Reproduzir automaticamente ao carregar o leitor';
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
$string['completiondetail:completionpercent'] = 'Tem de assistir a {$a}% do vídeo';
$string['completionpercent'] = 'Requer percentagem';
$string['completionpercent_error'] = 'Aceita valores de 1 a 100';
$string['completionpercent_help'] = 'Define como concluído quando o aluno visualiza a percentagem definida do vídeo. São aceites valores de 1 a 100.';
$string['completionpercent_label'] = 'Ativar:&nbsp;';
$string['controls'] = 'Controlo';
$string['controls_captions'] = 'Legendas';
$string['controls_current-time'] = 'Hora Atual';
$string['controls_desc'] = 'Defina quais controlos serão exibidos para uploads ou ficheiros.';
$string['controls_duration'] = 'Duração';
$string['controls_fastForward'] = 'Avançar Rápido';
$string['controls_fullscreen'] = 'Ecrã Cheio';
$string['controls_mute'] = 'Silenciar';
$string['controls_pause'] = 'Pausar';
$string['controls_pip'] = 'Imagem na Imagem';
$string['controls_play'] = 'Reproduzir';
$string['controls_progress'] = 'Progresso';
$string['controls_restart'] = 'Reiniciar';
$string['controls_rewind'] = 'Retroceder';
$string['controls_settings'] = 'Definições';
$string['controls_volume'] = 'Volume';
$string['distractionfreemode'] = 'Modo sem distrações para vídeos';
$string['distractionfreemode_desc'] = 'Esta opção permite que os vídeos sejam exibidos em modo sem distrações, ocultando elementos da interface que podem desviar a atenção, proporcionando uma experiência de visualização mais focada.<br>Se a incorporação for do Google Drive com tamanhos de PDF/DOC/XLS, não será ativada.';
$string['distractionfreemode_h5p'] = 'Experiência sem distrações para o H5P do OttFlix';
$string['distractionfreemode_h5p_desc'] = 'Esta opção permite apresentar os H5Ps criados no OttFlix em modo sem distrações, ocultando elementos da interface que possam desviar a atenção e garantindo uma visualização mais limpa e focada.';
$string['dnduploadlabel-mp3'] = 'Adicionar áudio com Super Vídeo';
$string['dnduploadlabel-mp4'] = 'Adicionar vídeo com Super Vídeo';
$string['dnduploadlabeltext'] = 'Adicionar vídeo com Super Vídeo';
$string['error_default'] = 'Ocorreu um erro desconhecido.';
$string['error_media_err_aborted'] = 'Cancelou a reprodução do vídeo.';
$string['error_media_err_decode'] = 'A reprodução do vídeo foi cancelada devido a um problema de ficheiro corrompido ou porque o vídeo utiliza funcionalidades que o seu navegador não suporta.';
$string['error_media_err_network'] = 'Devido a um erro na rede, o descarregamento do vídeo foi cancelado.';
$string['error_media_err_src_not_supported'] = 'O vídeo não pôde ser carregado, porque houve um erro no servidor ou na rede ou porque o formato não é suportado.';
$string['filenotfound'] = 'Ficheiro não encontrado!';
$string['freemode_focus'] = 'Foco';
$string['freemode_focusmode'] = 'Modo foco';
$string['grade_approval'] = 'Definir nota para';
$string['grade_approval_0'] = 'Sem notas';
$string['grade_approval_1'] = 'Nota baseada na percentagem de visualizações do vídeo';
$string['hls_auto'] = 'Automático';
$string['hls_error'] = 'Não foi possível reproduzir a transmissão. Verifique o acesso, a ligação e a configuração do servidor de streaming.';
$string['hls_libraryerror'] = 'Não foi possível carregar o leitor de streaming. Verifique a ligação e recarregue a atividade.';
$string['hls_live'] = 'Transmissão em direto: o progresso percentual não está disponível.';
$string['hls_unknown'] = 'A verificar se a transmissão tem duração fixa. O progresso percentual depende dessa confirmação.';
$string['hls_unsupported'] = 'Este dispositivo não suporta reprodução HLS.';
$string['idnotfound'] = 'Hiperligação não reconhecida como sendo do Youtube, Google Drive ou Vimeo';
$string['kapture_aborted_upload_ottflix'] = 'O carregamento para o OttFlix foi cancelado!';
$string['kapture_app_title'] = 'OTTFlix Kapture';
$string['kapture_approve_permission'] = 'Selecione <b><i>Permitir</i></b> quando o seu navegador solicitar permissões.';
$string['kapture_camera'] = 'Câmara';
$string['kapture_camera_size'] = 'Tamanho da câmara';
$string['kapture_contact_support_error'] = 'Contacte o suporte e comunique o erro';
$string['kapture_countdown'] = 'Contagem decrescente';
$string['kapture_erro_camera_microfone.'] = 'Ocorreu um erro ao solicitar acesso à câmara e ao microfone.';
$string['kapture_error'] = 'Erro:';
$string['kapture_error_accessing_camera'] = 'Erro ao aceder à câmara ou ao capturar o ecrã';
$string['kapture_finish'] = 'Terminar';
$string['kapture_finish_recording'] = 'Terminar gravação';
$string['kapture_fullscreen'] = 'Ecrã inteiro';
$string['kapture_inverter_camera'] = 'Inverter câmara';
$string['kapture_layout_1'] = 'Esquema 1';
$string['kapture_layout_2'] = 'Esquema 2';
$string['kapture_layout_3'] = 'Esquema 3';
$string['kapture_layout_4'] = 'Esquema 4';
$string['kapture_layout_5'] = 'Esquema 5';
$string['kapture_layout_6'] = 'Esquema 6';
$string['kapture_layout_cam'] = 'Esquema da câmara';
$string['kapture_layout_presentation'] = 'Esquema da apresentação';
$string['kapture_loading_documents'] = 'A carregar documentos...';
$string['kapture_logo_title'] = 'Logótipo';
$string['kapture_microfone'] = 'Microfone';
$string['kapture_none_camera'] = 'Não utilizar a câmara';
$string['kapture_not_supported_mobile'] = 'Não suportado em dispositivos móveis';
$string['kapture_or'] = 'ou';
$string['kapture_ottflix'] = 'OttFlix';
$string['kapture_ottflix_upload_failure'] = 'O carregamento para o OttFlix falhou';
$string['kapture_processing'] = 'A processar...';
$string['kapture_requires_camera'] = 'O Kapture precisa de acesso ao seu microfone e à sua câmara.';
$string['kapture_round_camera'] = 'Câmara redonda';
$string['kapture_save_computer'] = 'Guardar no computador';
$string['kapture_save_ottflix'] = 'Enviar para o OttFlix';
$string['kapture_save_recording_ottflix'] = 'Guarde a sua gravação no OttFlix';
$string['kapture_search_files'] = 'Pesquisar ficheiros';
$string['kapture_select_presentation'] = 'Selecionar a apresentação';
$string['kapture_select_slide'] = 'Selecionar diapositivo';
$string['kapture_send_new'] = 'Enviar novo';
$string['kapture_share_audio_system'] = 'Partilhar áudio do sistema';
$string['kapture_start_recording'] = 'Iniciar gravação';
$string['kapture_start_recording_fullscreen'] = 'Iniciar gravação em ecrã inteiro';
$string['kapture_switched_off'] = 'desligado';
$string['kapture_this_tab'] = 'Este separador';
$string['kapture_title_too_short'] = 'Título demasiado curto!';
$string['kapture_upload_completed'] = 'Carregamento concluído. A aguardar processamento!';
$string['kapture_video_default_title'] = 'Título do vídeo';
$string['kapture_video_title'] = 'Capturar';
$string['kapture_video_title_desc'] = 'Escolha um nome que seja fácil de encontrar mais tarde.';
$string['markers'] = 'Marcadores de vídeo';
$string['markers_destination'] = 'Destino:';
$string['markers_duplicate'] = 'Tempo de marcador duplicado.';
$string['markers_error'] = 'Utilize um marcador por linha no formato time | etiqueta | skip. Os tempos devem ser únicos e podem utilizar segundos, MM:SS ou HH:MM:SS.';
$string['markers_help'] = 'Adicione um marcador por linha utilizando <code>time | label</code>. Adicione <code>| skip</code> para mostrar um botão após esse marcador que salta para o marcador seguinte.<br><br>Exemplo:<br><code>00:30 | Question | skip<br>01:30 | Answer<br>02:10 | Next activity</code><br><br>O tempo pode ser introduzido como segundos, MM:SS ou HH:MM:SS. Os marcadores são ordenados automaticamente.';
$string['markers_jump'] = 'Ir para o marcador seguinte';
$string['markers_jumperror'] = 'Não foi possível saltar para o marcador. Tente novamente.';
$string['markers_nodestination'] = 'Não existe um marcador seguinte.';
$string['maxwidth'] = 'Largura Máxima para o Reprodutor de Vídeo';
$string['maxwidth_desc'] = 'Largura máxima, em pixels, para a qual o reprodutor de vídeo pode expandir. Valores abaixo de 500 pixels serão considerados. <br>Este valor é completamente ignorado quando o vídeo está em "Modo sem Distrações."';
$string['mobile_openbrowser'] = 'Abrir atividade no navegador';
$string['mobile_retry'] = 'Tentar novamente';
$string['mobile_youtubebrowserhelp'] = 'Se a reprodução funcionar no navegador, o Moodle continuará a registar o seu progresso de visualização.';
$string['mobile_youtubeembedding'] = 'O proprietário do vídeo não permite a reprodução incorporada.';
$string['mobile_youtubeerror153'] = 'O YouTube não conseguiu reproduzir este vídeo na aplicação.';
$string['mobile_youtubeinvalid'] = 'O vídeo ou os parâmetros do leitor do YouTube são inválidos.';
$string['mobile_youtubeloaderror'] = 'Não foi possível carregar o leitor do YouTube.';
$string['mobile_youtubeplaybackerror'] = 'O YouTube encontrou um erro de reprodução.';
$string['mobile_youtubeunavailable'] = 'Este vídeo está indisponível.';
$string['modulename'] = 'Super Vídeo';
$string['modulename_help'] = 'Este módulo permite adicionar vídeos Youtube, Google Drive ou Vimeo dentro do Moodle.';
$string['modulenameplural'] = 'Super Vídeos';
$string['no_data'] = 'Sem registos';
$string['origem_drive'] = 'Vídeo do Google Drive';
$string['origem_drive_help'] = 'Hiperligação para um vídeo armazenado no seu Google Drive. Ajuste as configurações de partilha para permitir o acesso ao vídeo.';
$string['origem_embed'] = 'Incorporação personalizada (iframe)';
$string['origem_embed_help'] = 'Utilize esta opção para incorporar um leitor de vídeo personalizado através de iframe. Cole o URL completo da página do seu leitor incorporado (por exemplo, https://example.com/embed/player/?src=https://example.com/video.m3u8).';
$string['origem_link'] = 'Hiperligaçao para um vídeo';
$string['origem_link_help'] = 'Use esta opção para indicar o URL direto para qualquer origem de vídeo. Certifique-se que a hiperligação é válida e está acessível.';
$string['origem_name'] = 'Origem do vídeo';
$string['origem_ottflix'] = 'Link ou Identificador OttFlix';
$string['origem_ottflix_help'] = 'Use esta opção para vincular a um vídeo disponível no OttFlix. Pode introduzir o link ou o identificador do vídeo.';
$string['origem_pandavideo'] = 'Vídeo do Panda Video';
$string['origem_pandavideo_help'] = 'Ligação para um vídeo armazenado no seu Panda Video.';
$string['origem_upload'] = 'Carregar um Vídeo';
$string['origem_upload_help'] = 'Selecione esta opção para carregar um ficheiro de vídeo diretamente do seu dispositivo. Os formatos suportados incluem MP3, MP4, WEBM, M4V, MOV, AAC e M4A.';
$string['origem_vimeo'] = 'Vídeo do Vimeo';
$string['origem_vimeo_help'] = 'Indique o URL de um vídeo do Vimeo. Certifique-se que o vídeo está acessível ao público e não está protegido por senha.';
$string['origem_youtube'] = 'Vídeo do YouTube';
$string['origem_youtube_help'] = 'Indique o URL de um vídeo público do YouTube. Certifique-se de que o vídeo não está definido como privado ou restrito.';
$string['ottflix'] = 'Módulo Super Vídeos';
$string['ottflix_ia'] = 'Mostrar as funcionalidades de IA disponíveis no OttFlix';
$string['ottflix_ia_accordion'] = 'Glossário';
$string['ottflix_ia_advancedtext'] = 'Livro Digital';
$string['ottflix_ia_desc'] = 'Ao selecionar qualquer uma das opções de IA abaixo, o vídeo será apresentado no formato <strong>H5P</strong> na sua atividade. Todas as funcionalidades escolhidas serão automaticamente incorporadas no conteúdo H5P.<br>
- Se ativar <strong>apenas</strong> <a target="_blank" href="https://h5p.org/interactive-video" target="_blank" rel="noopener">Vídeo Interativo</a>, o resultado será um simples vídeo interativo H5P.<br>
- Se ativar outros itens além do Vídeo Interativo, o conteúdo será apresentado no formato <a target="_blank" href="https://h5p.org/content-types/interactive-book" target="_blank" rel="noopener">Livro Interativo</a>, com o Vídeo Interativo como primeiro elemento.';
$string['ottflix_ia_dialogcards'] = 'Cartões de Memória';
$string['ottflix_ia_dragtext'] = 'Jogo Arrastar as Palavras';
$string['ottflix_ia_interactivevideo'] = 'Vídeo Interativo';
$string['ottflix_ia_questionset'] = 'Questionários';
$string['ottflix_privacy_desc'] = 'Ao utilizar o leitor convencional do OttFlix, o SuperVideo envia o nome completo, o endereço de correio eletrónico, o identificador do utilizador no Moodle, o identificador do módulo da disciplina e o identificador do vídeo ao serviço configurado para solicitar a reprodução. Verifique o tratamento de dados do serviço e a política de privacidade da sua instituição antes de configurar a integração.';
$string['ottflix_title'] = 'Integração com OttFlix';
$string['ottflix_token'] = 'Token de Acesso OttFlix';
$string['ottflix_token_desc'] = 'Introduza o token de acesso OttFlix para autenticação da solicitação.';
$string['ottflix_url'] = 'URL OttFlix';
$string['ottflix_url_desc'] = 'Introduza a URL OttFlix para integração.';
$string['overview_requiredviewing'] = 'Visualização obrigatória';
$string['pandavideo_title'] = 'Integração com Panda Videos';
$string['pandavideo_title_desc'] = 'Integração com o serviço de streaming Panda Videos para apresentar conteúdos hospedados na plataforma. Saiba mais em <a href="https://pandavideo.com.br/?ref=mjy1ndz" target="_blank" rel="noopener noreferrer">pandavideo.com.br</a>.';
$string['playersize'] = 'Tamanho do Vídeo';
$string['pluginadministration'] = 'Super Vídeos';
$string['pluginname'] = 'Super Vídeo';
$string['plyr_advertisement'] = 'Anúncio';
$string['plyr_all'] = 'Tudo';
$string['plyr_buffered'] = 'Carregado';
$string['plyr_captions'] = 'Legendas';
$string['plyr_currenttime'] = 'Tempo atual';
$string['plyr_disablecaptions'] = 'Desativar legendas';
$string['plyr_disabled'] = 'Desativado';
$string['plyr_download'] = 'Descarregar';
$string['plyr_duration'] = 'Duração';
$string['plyr_enablecaptions'] = 'Ativar legendas';
$string['plyr_enabled'] = 'Ativado';
$string['plyr_end'] = 'Fim';
$string['plyr_enterfullscreen'] = 'Entrar em ecrã inteiro';
$string['plyr_exitfullscreen'] = 'Sair do ecrã inteiro';
$string['plyr_fastforward'] = 'Avançar {seektime} s';
$string['plyr_frametitle'] = 'Leitor de {title}';
$string['plyr_loop'] = 'Repetição';
$string['plyr_menuback'] = 'Voltar ao menu anterior';
$string['plyr_mute'] = 'Silenciar';
$string['plyr_normal'] = 'Normal';
$string['plyr_pause'] = 'Pausa';
$string['plyr_pip'] = 'Imagem na imagem';
$string['plyr_play'] = 'Reproduzir';
$string['plyr_played'] = 'Reproduzido';
$string['plyr_quality'] = 'Qualidade';
$string['plyr_reset'] = 'Repor';
$string['plyr_restart'] = 'Reiniciar';
$string['plyr_rewind'] = 'Recuar {seektime} s';
$string['plyr_seek'] = 'Procurar posição';
$string['plyr_seeklabel'] = '{currentTime} de {duration}';
$string['plyr_settings'] = 'Configurações';
$string['plyr_speed'] = 'Velocidade';
$string['plyr_start'] = 'Início';
$string['plyr_unmute'] = 'Ativar som';
$string['plyr_volume'] = 'Volume';
$string['privacy:metadata'] = 'O SuperVideo armazena localmente o progresso de visualização e pode enviar dados pessoais a serviços externos de vídeo, consoante a integração utilizada.';
$string['privacy:metadata:externalcaptions'] = 'URLs externas de legendas configuradas pelo professor podem ser acessadas diretamente pelo navegador do usuário. O controlador não envia identificadores de usuários do Moodle.';
$string['privacy:metadata:externalcaptions:connection'] = 'Metadados normais da conexão, como endereço IP e informações do cliente, podem ficar visíveis para o servidor externo de legendas.';
$string['privacy:metadata:ottflix'] = 'Quando a integração com o OttFlix está configurada e um utilizador acede a uma atividade que utiliza o seu leitor de vídeo convencional, o SuperVideo envia os seguintes dados ao serviço configurado para solicitar a reprodução.';
$string['privacy:metadata:ottflix:enrollment'] = 'O identificador do módulo da disciplina do Moodle associado à atividade de vídeo, não o identificador da inscrição.';
$string['privacy:metadata:ottflix:identifier'] = 'O identificador do conteúdo de vídeo solicitado ao OttFlix.';
$string['privacy:metadata:ottflix:safetyplayer'] = 'O identificador do utilizador no Moodle enviado como identificador do utilizador no leitor.';
$string['privacy:metadata:ottflix:student_email'] = 'O endereço de correio eletrónico do utilizador que acede ao vídeo.';
$string['privacy:metadata:ottflix:student_name'] = 'O nome completo do utilizador que acede ao vídeo.';
$string['privacy:metadata:supervideo_view'] = 'Um registo da interação do utilizador com o reprodutor de vídeo, como os eventos de reprodução e pausa.';
$string['privacy:metadata:supervideo_view:cm_id'] = 'O ID do módulo do curso onde o vídeo está localizado.';
$string['privacy:metadata:supervideo_view:currenttime'] = 'O tempo de reprodução atual no vídeo quando a interação foi registada.';
$string['privacy:metadata:supervideo_view:duration'] = 'A duração total do vídeo em segundos.';
$string['privacy:metadata:supervideo_view:map'] = 'Um mapa da interação do utilizador com o vídeo, incluindo pausas, repetições e saltos.';
$string['privacy:metadata:supervideo_view:percent'] = 'A percentagem do vídeo assistido pelo utilizador.';
$string['privacy:metadata:supervideo_view:progresssecret'] = 'Segredo aleatório do servidor utilizado para validar a chave de progresso da visualização.';
$string['privacy:metadata:supervideo_view:progressstate'] = 'Relógio de reprodução do servidor, limite de tempo e identificadores dos lotes processados recentemente.';
$string['privacy:metadata:supervideo_view:timecreated'] = 'A data e hora em que o registo da interação do vídeo foi criado.';
$string['privacy:metadata:supervideo_view:timemodified'] = 'A data e hora em que o registo da interação do vídeo foi modificado pela última vez.';
$string['privacy:metadata:supervideo_view:user_id'] = 'O ID do utilizador que interagiu com o vídeo.';
$string['privacy:progress'] = 'Progresso da visualização do vídeo';
$string['progressinterval'] = 'Intervalo de envio do progresso';
$string['progressinterval_desc'] = 'O progresso é enviado sempre que o vídeo é colocado em pausa, reproduzido ou terminado e a cada N segundos, conforme o intervalo selecionado. O leitor guarda o progresso e envia-o todo de uma só vez.';
$string['progressinterval_seconds'] = '{$a} segundos';
$string['record_kapture'] = 'Grave o seu vídeo com o Kapture';
$string['report'] = 'Relatório';
$string['report_all'] = 'Todas as visualizações deste aluno';
$string['report_assistiu'] = 'Data da visualização';
$string['report_comecou'] = 'Início da visualização';
$string['report_duracao'] = 'Duração do vídeo';
$string['report_email'] = 'E-mail';
$string['report_filename'] = 'Pré-visualização do vídeo do Super Vídeo - {$a}';
$string['report_filename_geral'] = 'Geral';
$string['report_map'] = 'Ver mapa';
$string['report_nome'] = 'Nome completo';
$string['report_porcentagem'] = 'Percentagem da visualização';
$string['report_tempo'] = 'Duração da visualização';
$string['report_terminou'] = 'Fim da visualização';
$string['report_title'] = 'Relatório';
$string['report_userid'] = 'ID do utilizador';
$string['report_visualizacoes'] = 'Visualizações';
$string['repository_ottflix_disable'] = 'O repositório OttFlix está instalado mas não está ativo. <a href="{$a}/admin/repository.php">Clique aqui para o ativar</a> e facilitar a organização dos seus vídeos e ficheiros.';
$string['repository_ottflix_notinstall'] = 'O repositório OttFlix não está instalado. Recomendamos <a href="https://moodle.org/plugins/repository_ottflix">clicar aqui</a> para o instalar e simplificar o acesso e organização dos seus vídeos e ficheiros.';
$string['repository_pandavideo_disable'] = 'O repositório Panda Video está instalado mas não está ativo. <a href="{$a}/admin/repository.php">Clique aqui para o ativar</a> e otimizar a utilização dos seus vídeos.';
$string['repository_pandavideo_notinstall'] = 'O repositório Panda Video não está instalado. Recomendamos <a href="https://moodle.org/plugins/repository_pandavideo">clicar aqui</a> para o instalar e facilitar a pesquisa e utilização dos seus vídeos.';
$string['settings_obrigatorio_desmarcado'] = 'Será desativado para todos e não será possível editá-lo no FORM';
$string['settings_obrigatorio_marcado'] = 'Será ativado para todos e não será possível editá-lo no FORM';
$string['settings_opcional_desmarcado'] = 'O FORM aparecerá desativado e o professor pode ativar ou desativar';
$string['settings_opcional_marcado'] = 'O FORM aparecerá ativado e o professor pode ativar ou desativar';
$string['showcontrols'] = 'Exibir controlos';
$string['showcontrols_desc'] = 'Exibir controlos do reprodutor para YouTube e Vimeo.';
$string['showmap'] = 'Mostrar mapa';
$string['showmap_desc'] = 'Se selecionado, mostra o mapa após o leitor de vídeo!';
$string['speed'] = 'Controlo de velocidade';
$string['speed_0_5'] = 'Velocidade 0.5x';
$string['speed_0_75'] = 'Velocidade 0.75x';
$string['speed_1'] = 'Velocidade normal';
$string['speed_1_25'] = 'Velocidade 1.25x';
$string['speed_1_5'] = 'Velocidade 1.5x';
$string['speed_1_75'] = 'Velocidade 1.75x';
$string['speed_2'] = 'Velocidade 2x';
$string['speed_4'] = 'Velocidade 4x';
$string['speed_desc'] = 'Defina quais opções de velocidade serão exibidas no reprodutor';
$string['supervideo:addinstance'] = 'Criar novas atividades com Super Vídeo';
$string['supervideo:view'] = 'Visualizar e interagir com o Super Vídeo';
$string['supervideo:view_report'] = 'Ver relatórios do SuperVideo';
$string['transcriptdownload'] = 'Oferecer download da transcrição';
$string['transcriptenabled'] = 'Habilitar transcrição interativa';
$string['videofile'] = 'Ou selecione um arquivo MP3, MP4 ou WebM';
$string['videofile_help'] = 'Pode carregar um ficheiro MP3 ou MP4, guardá-lo na pasta MoodleData e mostrar no leitor do Super Vídeo';
$string['videourl_error'] = 'URL do Super Vídeo';
$string['videourl_help'] = '<h4>Youtube</h4>
<div>Adicione o URL de um vídeo do Youtube que pretende adicionar à disciplina:</div>
<div><strong>Ex:</strong> https://www.youtube.com/watch?v=SNhUMChfolc</div>
<div><strong>Ex:</strong> https://youtu.be/kwjhXQUpyvA</div>
<h4>Google Drive</h4>
<div>No Google Drive, clique em partilhar o vídeo, defina as permissões e cole a ligação aqui.</div>
<h4>Vimeo</h4>
<div>Adicione o URL de um vídeo do Vimeo que pretende adicionar à disciplina:</div>
<div><strong>Ex:</strong> https://vimeo.com/300138942</div>
<h4>Vídeo ou áudio externo</h4>
<div>Adicione o URL de um vídeo alojado no seu próprio servidor:</div>
<div><strong>Ex:</strong> https://host.com.br/file/video.mp4</div>
<div><strong>Ex:</strong> https://host.com.br/file/video.mp3</div>';
$string['your_map_view'] = 'O seu mapa de visualização:';
