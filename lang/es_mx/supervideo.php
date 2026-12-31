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

$string['autoplay'] = 'Reproducir automaticamente';
$string['autoplay_desc'] = 'Reproducir automáticamente la  carga del reproductor';
$string['caption_download'] = 'Descargar transcripción';
$string['caption_follow'] = 'Seguir reproducción';
$string['caption_invalid'] = 'Configuración de subtítulos no válida. Revisa las pistas y recarga el formulario si es necesario.';
$string['caption_invalidfile'] = 'Selecciona un archivo WebVTT (.vtt) o SubRip (.srt) UTF-8 válido (máximo 5 MiB y 50 000 fragmentos).';
$string['caption_invalidlanguage'] = 'Introduce una etiqueta de idioma válida.';
$string['caption_invalidurl'] = 'Introduce una URL HTTPS absoluta sin credenciales incluidas.';
$string['caption_loaderror'] = 'No se pudo cargar esta pista. Comprueba el archivo o el acceso al servidor externo.';
$string['caption_loading'] = 'Cargando subtítulos…';
$string['caption_more'] = 'Mostrar más';
$string['caption_noresults'] = 'No se encontraron fragmentos.';
$string['caption_previous'] = 'Fragmentos anteriores';
$string['caption_search'] = 'Buscar en la transcripción';
$string['caption_show'] = 'Mostrar subtítulos';
$string['caption_singledefault'] = 'Solo una pista puede ser predeterminada.';
$string['caption_transcript'] = 'Transcripción';
$string['captionadd'] = 'Añadir subtítulo';
$string['captioncc'] = 'Subtítulos accesibles (CC)';
$string['captiondefault'] = 'Pista predeterminada';
$string['captiondelete'] = 'Eliminar esta pista al guardar';
$string['captionfile'] = 'Archivo WebVTT o SRT local';
$string['captionheader'] = 'Subtítulos y transcripción';
$string['captionkind'] = 'Tipo de subtítulo';
$string['captionlabel'] = 'Nombre de la pista';
$string['captionlanguage'] = 'Etiqueta de idioma (p. ej. en, es-MX)';
$string['captionnotice'] = 'Configura hasta 20 pistas para medios locales o enlazados, YouTube y Vimeo. Los archivos locales pueden ser WebVTT (.vtt) o SubRip (.srt, convertido a WebVTT al guardar); las URL externas deben ser WebVTT. En YouTube y Vimeo, el texto se muestra como transcripción debajo del reproductor. Solo se permite una pista predeterminada. El navegador del usuario solicita las URL externas.';
$string['captionorder'] = 'Orden de visualización';
$string['captionrow'] = 'Subtítulo {$a}';
$string['captionsource'] = 'Origen de subtítulos';
$string['captionsubtitles'] = 'Subtítulos';
$string['captionurl'] = 'URL HTTPS externa';
$string['completiondetail:completionpercent'] = 'Usted debe ver el  {$a}% del video';
$string['completionpercent'] = 'Requerir porcentaje';
$string['completionpercent_error'] = 'Aceptar valores de 1 a 100';
$string['completionpercent_help'] = 'Se configura completado cuando el estudiante ve el porcentaje configurado del video. Acepta valores de 1 a 100.';
$string['completionpercent_label'] = 'Habilitar:&nbsp;';
$string['controls'] = 'Controles';
$string['controls_captions'] = 'Subtítulos';
$string['controls_current-time'] = 'Hora actual';
$string['controls_desc'] = 'Define qué controles se mostrarán para cargas o archivos.';
$string['controls_duration'] = 'Duración';
$string['controls_fastForward'] = 'Avance rápido';
$string['controls_fullscreen'] = 'Pantalla completa';
$string['controls_mute'] = 'Mudo';
$string['controls_pause'] = 'Pausa';
$string['controls_pip'] = 'Imagen en imagen';
$string['controls_play'] = 'Reproducir';
$string['controls_progress'] = 'Progreso';
$string['controls_restart'] = 'Reiniciar';
$string['controls_rewind'] = 'Rebobinar';
$string['controls_settings'] = 'Configuraciones';
$string['controls_volume'] = 'Volumen';
$string['distractionfreemode'] = 'Modo sin distracciones para videos';
$string['distractionfreemode_desc'] = 'Esta opción permite que los videos se muestren en modo sin distracciones, ocultando elementos de la interfaz que puedan desviar la atención, proporcionando una experiencia de visualización más enfocada.<br>Si la incrustación es de Google Drive con tamaños de PDF/DOC/XLS, no estará habilitada.';
$string['distractionfreemode_h5p'] = 'Experiencia sin distracciones para H5P de OttFlix';
$string['distractionfreemode_h5p_desc'] = 'Esta opción permite mostrar los H5P creados en OttFlix en modo sin distracciones, ocultando elementos de la interfaz que puedan desviar la atención y asegurando una experiencia de visualización más limpia y enfocada.';
$string['dnduploadlabel-mp3'] = 'Añadir Audio con Super Video';
$string['dnduploadlabel-mp4'] = 'Añadir Video con Super Video';
$string['dnduploadlabeltext'] = 'Añadir Video con Super Video';
$string['error_default'] = 'Ocurrió un error desconocido.';
$string['error_media_err_aborted'] = 'Abortaste la reproducción del video.';
$string['error_media_err_decode'] = 'La reproducción del video se detuvo debido a un problema de corrupción o porque el video usaba funciones que tu navegador no soportaba.';
$string['error_media_err_network'] = 'Un error de red causó que la descarga del video fallara a la mitad.';
$string['error_media_err_src_not_supported'] = 'No se pudo cargar el video, ya sea porque falló el servidor o la red, o porque el formato no es compatible.';
$string['filenotfound'] = '¡Archivo no encontrado!';
$string['freemode_focus'] = 'Foco';
$string['freemode_focusmode'] = 'Modo foco';
$string['grade_approval'] = 'Configurar calificación para';
$string['grade_approval_0'] = 'Sin calificaciones';
$string['grade_approval_1'] = 'Calificación basada en porcentaje de vistas de video';
$string['hls_auto'] = 'Automático';
$string['hls_error'] = 'No se pudo reproducir la transmisión. Comprueba el acceso, la conexión y la configuración del servidor de streaming.';
$string['hls_libraryerror'] = 'No se pudo cargar el reproductor. Comprueba la conexión y vuelve a cargar la actividad.';
$string['hls_live'] = 'Transmisión en directo: el progreso porcentual no está disponible.';
$string['hls_unknown'] = 'Comprobando si la transmisión tiene duración fija. El progreso porcentual requiere esta confirmación.';
$string['hls_unsupported'] = 'Este dispositivo no admite reproducción HLS.';
$string['idnotfound'] = 'Enlace  no reconocido como YouTube, GoogleDrive o Vimeo';
$string['kapture_aborted_upload_ottflix'] = '¡Se canceló la carga a OttFlix!';
$string['kapture_app_title'] = 'OTTFlix Kapture';
$string['kapture_approve_permission'] = 'Selecciona <b><i>Permitir</i></b> cuando tu navegador solicite permisos.';
$string['kapture_camera'] = 'Cámara';
$string['kapture_camera_size'] = 'Tamaño de la cámara';
$string['kapture_contact_support_error'] = 'Contacta al soporte y reporta el error';
$string['kapture_countdown'] = 'Cuenta regresiva';
$string['kapture_erro_camera_microfone.'] = 'Ocurrió un error al solicitar acceso a la cámara y al micrófono.';
$string['kapture_error'] = 'Error:';
$string['kapture_error_accessing_camera'] = 'Error al acceder a la cámara o al capturar la pantalla';
$string['kapture_finish'] = 'Finalizar';
$string['kapture_finish_recording'] = 'Finalizar grabación';
$string['kapture_fullscreen'] = 'Pantalla completa';
$string['kapture_inverter_camera'] = 'Voltear cámara';
$string['kapture_layout_1'] = 'Diseño 1';
$string['kapture_layout_2'] = 'Diseño 2';
$string['kapture_layout_3'] = 'Diseño 3';
$string['kapture_layout_4'] = 'Diseño 4';
$string['kapture_layout_5'] = 'Diseño 5';
$string['kapture_layout_6'] = 'Diseño 6';
$string['kapture_layout_cam'] = 'Diseño de cámara';
$string['kapture_layout_presentation'] = 'Diseño de presentación';
$string['kapture_loading_documents'] = 'Cargando documentos...';
$string['kapture_logo_title'] = 'Logotipo';
$string['kapture_microfone'] = 'Micrófono';
$string['kapture_none_camera'] = 'No usar la cámara';
$string['kapture_not_supported_mobile'] = 'No es compatible en móviles';
$string['kapture_or'] = 'o';
$string['kapture_ottflix'] = 'OttFlix';
$string['kapture_ottflix_upload_failure'] = 'La carga a OttFlix falló';
$string['kapture_processing'] = 'Procesando...';
$string['kapture_requires_camera'] = 'Kapture necesita acceso a tu micrófono y cámara.';
$string['kapture_round_camera'] = 'Cámara redonda';
$string['kapture_save_computer'] = 'Guardar en la computadora';
$string['kapture_save_ottflix'] = 'Enviar a OttFlix';
$string['kapture_save_recording_ottflix'] = 'Guarda tu grabación en OttFlix';
$string['kapture_search_files'] = 'Buscar archivos';
$string['kapture_select_presentation'] = 'Selecciona la presentación';
$string['kapture_select_slide'] = 'Seleccionar diapositiva';
$string['kapture_send_new'] = 'Enviar nuevo';
$string['kapture_share_audio_system'] = 'Compartir audio del sistema';
$string['kapture_start_recording'] = 'Iniciar grabación';
$string['kapture_start_recording_fullscreen'] = 'Iniciar grabación en pantalla completa';
$string['kapture_switched_off'] = 'desactivado';
$string['kapture_this_tab'] = 'Esta pestaña';
$string['kapture_title_too_short'] = '¡El título es demasiado corto!';
$string['kapture_upload_completed'] = '¡Carga completada! En espera de procesamiento.';
$string['kapture_video_default_title'] = 'Título del video';
$string['kapture_video_title'] = 'Capturar';
$string['kapture_video_title_desc'] = 'Elige un nombre que sea fácil de encontrar más tarde.';
$string['markers'] = 'Marcadores de vídeo';
$string['markers_destination'] = 'Destino:';
$string['markers_duplicate'] = 'Tiempo de marcador duplicado.';
$string['markers_error'] = 'Utilice un marcador por línea en el formato hora | etiqueta | skip. Los tiempos deben ser únicos y pueden usar segundos, MM:SS o HH:MM:SS.';
$string['markers_help'] = 'Agregue un marcador por línea usando <code>time | label</code>. Agregue <code>| skip</code> para mostrar un botón después de ese marcador que salta al siguiente marcador.<br><br>Ejemplo:<br><code>00:30 | Question | skip<br>01:30 | Answer<br>02:10 | Next activity</code><br><br>El tiempo se puede ingresar como segundos, MM:SS, o HH:MM:SS. Los marcadores se ordenan automáticamente.';
$string['markers_jump'] = 'Saltar al siguiente marcador';
$string['markers_jumperror'] = 'No se pudo saltar al marcador. Inténtalo de nuevo.';
$string['markers_nodestination'] = 'No hay un marcador siguiente.';
$string['maxwidth'] = 'Ancho Máximo para Reproductor de Video';
$string['maxwidth_desc'] = 'Ancho máximo, en píxeles, al que puede expandirse el reproductor de video. Se considerarán valores por debajo de 500 píxeles.<br>Este valor se ignora completamente cuando el video está en "Modo sin distracciones".';
$string['mobile_openbrowser'] = 'Abrir actividad en el navegador';
$string['mobile_retry'] = 'Intentar de nuevo';
$string['mobile_youtubebrowserhelp'] = 'Si el video se reproduce en el navegador, Moodle seguirá registrando allí tu progreso de visualización.';
$string['mobile_youtubeembedding'] = 'El propietario del video no permite la reproducción insertada.';
$string['mobile_youtubeerror153'] = 'YouTube no pudo reproducir este video en la aplicación.';
$string['mobile_youtubeinvalid'] = 'El video o los parámetros del reproductor de YouTube no son válidos.';
$string['mobile_youtubeloaderror'] = 'No se pudo cargar el reproductor de YouTube.';
$string['mobile_youtubeplaybackerror'] = 'YouTube encontró un error de reproducción.';
$string['mobile_youtubeunavailable'] = 'Este video no está disponible.';
$string['modulename'] = 'Super Video';
$string['modulename_help'] = 'Este módulo añade un Super Video dentro de Moodle.';
$string['modulenameplural'] = 'Super Videos';
$string['no_data'] = 'Sin registros';
$string['origem_drive'] = 'Video desde Google Drive';
$string['origem_drive_help'] = 'Enlace a un video almacenado en tu Google Drive. Asegúrate de ajustar la configuración de compartición para permitir el acceso al video.';
$string['origem_embed'] = 'Incrustación personalizada (iframe)';
$string['origem_embed_help'] = 'Utilice esta opción para incrustar un reproductor de video personalizado mediante iframe. Pegue la URL completa de la página de su reproductor de incrustación (p. ej. https://example.com/embed/player/?src=https://example.com/video.m3u8).';
$string['origem_link'] = 'Enlace a un Video';
$string['origem_link_help'] = 'Usa esta opción para proporcionar una URL directa a cualquier fuente de video. Asegúrate de que el enlace sea válido y accesible.';
$string['origem_name'] = 'Fuente del Video';
$string['origem_ottflix'] = 'Enlace o identificador de OttFlix';
$string['origem_ottflix_help'] = 'Usa esta opción para enlazar un video disponible en OttFlix. Puedes ingresar el enlace o el identificador del video.';
$string['origem_pandavideo'] = 'Video de Panda Video';
$string['origem_pandavideo_help'] = 'Enlace a un video almacenado en tu Panda Video.';
$string['origem_upload'] = 'Subir un Video';
$string['origem_upload_help'] = 'Selecciona esta opción para subir un archivo de video directamente desde tu dispositivo. Los formatos compatibles incluyen MP3, MP4, WEBM, M4V, MOV, AAC y M4A.';
$string['origem_vimeo'] = 'Video desde Vimeo';
$string['origem_vimeo_help'] = 'Proporciona la URL de un video de Vimeo. Asegúrate de que el video sea públicamente accesible y no esté protegido por contraseña.';
$string['origem_youtube'] = 'Video desde YouTube';
$string['origem_youtube_help'] = 'Introduce la URL de un video público de YouTube. Asegúrate de que el video no esté configurado como privado o restringido.';
$string['ottflix'] = 'Módulo de Súper Video';
$string['ottflix_ia'] = 'Mostrar funciones de IA disponibles en OttFlix';
$string['ottflix_ia_accordion'] = 'Glosario';
$string['ottflix_ia_advancedtext'] = 'Libro digital';
$string['ottflix_ia_desc'] = 'Cuando selecciones cualquiera de las opciones de IA a continuación, el video se mostrará en formato <strong>H5P</strong> en tu actividad. Todas las funciones elegidas se incrustarán automáticamente en el contenido H5P.<br>
- Si habilitas <strong>solo</strong> <a target="_blank" href="https://h5p.org/interactive-video" target="_blank" rel="noopener">Video Interactivo</a>, el resultado será un simple video interactivo H5P.<br>
- Si habilitas otros elementos además de Video Interactivo, el contenido se entregará en formato <a target="_blank" href="https://h5p.org/content-types/interactive-book" target="_blank" rel="noopener">Libro Interactivo</a>, con el Video Interactivo como primer elemento.';
$string['ottflix_ia_dialogcards'] = 'Tarjetas de memoria';
$string['ottflix_ia_dragtext'] = 'Juego Arrastra las Palabras';
$string['ottflix_ia_interactivevideo'] = 'Video Interactivo';
$string['ottflix_ia_questionset'] = 'Exámenes';
$string['ottflix_privacy_desc'] = 'Al utilizar el reproductor convencional de OttFlix, Super Video envía el nombre completo, el correo electrónico, el identificador del usuario en Moodle, el identificador del módulo del curso y el identificador del video al servicio configurado para solicitar la reproducción. Revise el tratamiento de datos del servicio y la política de privacidad de su institución antes de configurar la integración.';
$string['ottflix_title'] = 'Integración con OttFlix';
$string['ottflix_token'] = 'Token de acceso de OttFlix';
$string['ottflix_token_desc'] = 'Introduzca el token de acceso de OttFlix para la autenticación de la solicitud.';
$string['ottflix_url'] = 'URL de OttFlix';
$string['ottflix_url_desc'] = 'Introduzca la URL de OttFlix para la integración.';
$string['overview_requiredviewing'] = 'Visualización requerida';
$string['pandavideo_title'] = 'Integración con Panda Videos';
$string['pandavideo_title_desc'] = 'Integración con el servicio de streaming Panda Videos para mostrar contenido alojado en la plataforma. Más información en <a href="https://pandavideo.com.br/?ref=mjy1ndz" target="_blank" rel="noopener noreferrer">pandavideo.com.br</a>.';
$string['playersize'] = 'Tamaño del video';
$string['pluginadministration'] = 'Super Videos';
$string['pluginname'] = 'Super Video';
$string['plyr_advertisement'] = 'Anuncio';
$string['plyr_all'] = 'Todo';
$string['plyr_buffered'] = 'Cargado';
$string['plyr_captions'] = 'Subtítulos';
$string['plyr_currenttime'] = 'Tiempo actual';
$string['plyr_disablecaptions'] = 'Desactivar subtítulos';
$string['plyr_disabled'] = 'Desactivados';
$string['plyr_download'] = 'Descargar';
$string['plyr_duration'] = 'Duración';
$string['plyr_enablecaptions'] = 'Activar subtítulos';
$string['plyr_enabled'] = 'Activados';
$string['plyr_end'] = 'Fin';
$string['plyr_enterfullscreen'] = 'Pantalla completa';
$string['plyr_exitfullscreen'] = 'Salir de pantalla completa';
$string['plyr_fastforward'] = 'Avanzar {seektime} s';
$string['plyr_frametitle'] = 'Reproductor de {title}';
$string['plyr_loop'] = 'Repetir';
$string['plyr_menuback'] = 'Volver al menú anterior';
$string['plyr_mute'] = 'Silenciar';
$string['plyr_normal'] = 'Normal';
$string['plyr_pause'] = 'Pausa';
$string['plyr_pip'] = 'Imagen en imagen';
$string['plyr_play'] = 'Reproducir';
$string['plyr_played'] = 'Reproducido';
$string['plyr_quality'] = 'Calidad';
$string['plyr_reset'] = 'Restablecer';
$string['plyr_restart'] = 'Reiniciar';
$string['plyr_rewind'] = 'Retroceder {seektime} s';
$string['plyr_seek'] = 'Buscar posición';
$string['plyr_seeklabel'] = '{currentTime} de {duration}';
$string['plyr_settings'] = 'Configuración';
$string['plyr_speed'] = 'Velocidad';
$string['plyr_start'] = 'Inicio';
$string['plyr_unmute'] = 'Activar sonido';
$string['plyr_volume'] = 'Volumen';
$string['privacy:metadata'] = 'Super Video almacena localmente el progreso de visualización y puede enviar datos personales a servicios externos de video según la integración utilizada.';
$string['privacy:metadata:externalcaptions'] = 'El navegador puede solicitar directamente las URL externas de subtítulos configuradas por el profesor. El controlador no envía identificadores de usuarios de Moodle.';
$string['privacy:metadata:externalcaptions:connection'] = 'El servidor externo puede recibir metadatos habituales de conexión, como la dirección IP y la información del cliente.';
$string['privacy:metadata:ottflix'] = 'Cuando la integración con OttFlix está configurada y un usuario accede a una actividad que utiliza su reproductor de video convencional, Super Video envía los siguientes datos al servicio configurado para solicitar la reproducción.';
$string['privacy:metadata:ottflix:enrollment'] = 'El identificador del módulo del curso de Moodle asociado a la actividad de video, no el identificador de inscripción.';
$string['privacy:metadata:ottflix:identifier'] = 'El identificador del contenido de video solicitado a OttFlix.';
$string['privacy:metadata:ottflix:safetyplayer'] = 'El identificador del usuario en Moodle enviado como identificador del usuario en el reproductor.';
$string['privacy:metadata:ottflix:student_email'] = 'La dirección de correo electrónico del usuario que accede al video.';
$string['privacy:metadata:ottflix:student_name'] = 'El nombre completo del usuario que accede al video.';
$string['privacy:metadata:supervideo_view'] = 'Un registro de la interacción del usuario con el reproductor de video, como eventos de reproducción y pausa.';
$string['privacy:metadata:supervideo_view:cm_id'] = 'El ID del módulo del curso donde se encuentra el vídeo.';
$string['privacy:metadata:supervideo_view:currenttime'] = 'El tiempo de reproducción actual del vídeo cuando se grabó la interacción.';
$string['privacy:metadata:supervideo_view:duration'] = 'La duración total del vídeo en segundos.';
$string['privacy:metadata:supervideo_view:map'] = 'Un mapa de la interacción del usuario con el video, incluyendo pausas, repeticiones y saltos.';
$string['privacy:metadata:supervideo_view:percent'] = 'El porcentaje del vídeo visto por el usuario.';
$string['privacy:metadata:supervideo_view:progresssecret'] = 'Secreto aleatorio del servidor para validar la clave de progreso de la visualización.';
$string['privacy:metadata:supervideo_view:progressstate'] = 'Reloj de reproducción del servidor, crédito de tiempo e identificadores de lotes procesados recientemente.';
$string['privacy:metadata:supervideo_view:timecreated'] = 'La marca de tiempo cuando se creó el registro de interacción de video.';
$string['privacy:metadata:supervideo_view:timemodified'] = 'La marca de tiempo cuando se modificó por última vez el registro de interacción de video.';
$string['privacy:metadata:supervideo_view:user_id'] = 'El ID del usuario que interactuó con el vídeo.';
$string['privacy:progress'] = 'Progreso de visualización de vídeo';
$string['progressinterval'] = 'Intervalo de envío del progreso';
$string['progressinterval_desc'] = 'El progreso se envía al pausar, iniciar o finalizar la reproducción y cada N segundos, según el intervalo seleccionado. El reproductor guarda el progreso y lo envía todo de una vez.';
$string['progressinterval_seconds'] = '{$a} segundos';
$string['record_kapture'] = 'Graba tu video con Kapture';
$string['report'] = 'Informe';
$string['report_all'] = 'Todas las vistas para este estudiante';
$string['report_assistiu'] = 'Visto cuando';
$string['report_comecou'] = 'Empezó a ver cuando';
$string['report_duracao'] = 'Duración del  video';
$string['report_email'] = 'Email';
$string['report_filename'] = 'Pre-visualización de video plugin Super Video - {$a}';
$string['report_filename_geral'] = 'General';
$string['report_map'] = 'Ver mapa';
$string['report_nome'] = 'Nombre completo';
$string['report_porcentagem'] = 'Porcentaje visto';
$string['report_tempo'] = 'Hora de visto';
$string['report_terminou'] = 'Terminó de ver cuando';
$string['report_title'] = 'Reporte';
$string['report_userid'] = 'ID del usuario';
$string['report_visualizacoes'] = 'Visualizaciones';
$string['repository_ottflix_disable'] = 'El repositorio de OttFlix está instalado pero no habilitado. <a href="{$a}/admin/repository.php">Haz clic aquí para habilitarlo</a> y facilitar la organización de tus videos y archivos.';
$string['repository_ottflix_notinstall'] = 'El repositorio de OttFlix no está instalado. Recomendamos <a href="https://moodle.org/plugins/repository_ottflix">hacer clic aquí</a> para instalarlo y simplificar el acceso y la organización de tus videos y archivos.';
$string['repository_pandavideo_disable'] = 'El repositorio de Panda Video está instalado pero no habilitado. <a href="{$a}/admin/repository.php">Haz clic aquí para habilitarlo</a> y optimizar el uso de tus videos.';
$string['repository_pandavideo_notinstall'] = 'El repositorio de Panda Video no está instalado. Recomendamos <a href="https://moodle.org/plugins/repository_pandavideo">hacer clic aquí</a> para instalarlo y facilitar la búsqueda y el uso de tus videos.';
$string['settings_obrigatorio_desmarcado'] = 'Estará deshabilitado para todos y no hay forma de editarlo en el FORMATO';
$string['settings_obrigatorio_marcado'] = 'Estará habilitado para todos y no hay forma de editarlo en el FORMATO';
$string['settings_opcional_desmarcado'] = 'El FORMATO aparecerá desactivado y el profesor lo puede activar o desactivar';
$string['settings_opcional_marcado'] = 'El FORMATO aparecerá activado y el profesor lo puede activar o desactivar';
$string['showcontrols'] = 'Controles de reproducción';
$string['showcontrols_desc'] = 'Mostrar los controles del reproductor para YouTube y Vimeo.';
$string['showmap'] = 'Mostrar mapa';
$string['showmap_desc'] = 'Si está marcado, muestra el mapa después del reproductor de video.';
$string['speed'] = 'Control de velocidad';
$string['speed_0_5'] = 'Velocidad 0,5x';
$string['speed_0_75'] = 'Velocidad 0,75x';
$string['speed_1'] = 'Velocidad normal';
$string['speed_1_25'] = 'Velocidad 1.25x';
$string['speed_1_5'] = 'Velocidad 1.5x';
$string['speed_1_75'] = 'Velocidad 1.75x';
$string['speed_2'] = 'Velocidad 2x';
$string['speed_4'] = 'Velocidad 4x';
$string['speed_desc'] = 'Define qué opciones de velocidad se mostrarán en el reproductor';
$string['supervideo:addinstance'] = 'Crear nuevas actividades con Super Video';
$string['supervideo:view'] = 'Ver e interactuar con Super Video';
$string['supervideo:view_report'] = 'Ver informes de SuperVideo';
$string['transcriptdownload'] = 'Ofrecer descarga de transcripción';
$string['transcriptenabled'] = 'Habilitar transcripción interactiva';
$string['videofile'] = 'O seleccione un archivo MP3, MP4 o WebM';
$string['videofile_help'] = 'Usted puede subir un archivo MP3 o MP4, alojarlo en MoodleData y mostrarlo en el reproductor Super Video';
$string['videourl_error'] = 'URL de Super Video';
$string['videourl_help'] = '<h4>Youtube</h4>
<div>Agrega una URL de Youtube que quieras añadir al curso:</div>
<div><strong>Ej:</strong> https://www.youtube.com/watch?v=SNhUMChfolc</div>
<div><strong>Ej:</strong> https://youtu.be/kwjhXQUpyvA</div>
<h4>Google Drive</h4>
<div>En Google Drive, haz clic en compartir video, establece permisos y pega el enlace aquí.</div>
<h4>Vimeo</h4>
<div>Agrega una URL de Vimeo que quieras añadir al curso:</div>
<div><strong>Ej:</strong> https://vimeo.com/300138942</div>
<h4>Video o audio externo</h4>
<div>Agrega una URL de un video alojado en tu propio servidor:</div>
<div><strong>Ej:</strong> https://host.com.br/file/video.mp4</div>
<div><strong>Ej:</strong> https://host.com.br/file/video.mp3</div>';
$string['your_map_view'] = 'Tu mapa de visualización:';
