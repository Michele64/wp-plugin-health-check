=== Plugin Health Check ===
Contributors: michelechesi
Tags: plugins, maintenance, security, updates
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Comprueba cada plugin instalado con el directorio de WordPress.org y señala los plugins cerrados, abandonados o sin mantenimiento desde hace tiempo.

== Description ==

En cada comprobación, Plugin Health Check analiza todos los plugins instalados y los compara con el directorio de WordPress.org. Detecta:

* Plugins retirados del directorio (p. ej., por problemas de seguridad o infracciones de las normas)
* Plugins que llevan muchos meses sin recibir una actualización
* Plugins probados solo con una versión de WordPress claramente más antigua

Los resultados aparecen directamente como una columna adicional en la lista normal de plugins y en una página de informe propia en **Herramientas → Plugin Health**. Los umbrales de «Revisar» y «Acción necesaria» se pueden configurar libremente. Tras la configuración, el plugin comprueba por sí solo: la primera ejecución se inicia automáticamente y después la comprobación se ejecuta en segundo plano con el intervalo elegido (diario, semanal o mensual). Las notificaciones por correo cuando se requiere acción están activadas por defecto y se pueden ajustar o desactivar en los ajustes.

**Una nota sobre el valor «Probado hasta»:** este valor lo mantiene el propio autor del plugin y nadie más lo comprueba. Un hallazgo basado en él es una pista, no una prueba; la fecha de la última actualización suele decir más sobre lo bien mantenido que está un plugin.

== Installation ==

1. Descarga el ZIP actual desde el [repositorio de GitHub](https://github.com/Michele64/wp-plugin-health-check/releases)
2. Súbelo en **Plugins → Añadir nuevo → Subir plugin** o descomprímelo en `wp-content/plugins/`
3. Activa el plugin

Las actualizaciones se obtienen automáticamente del repositorio de GitHub; no hace falta ningún servidor de actualizaciones aparte.

== Changelog ==

= 1.5.9 =
* Corregido: las fechas «Última actualización» en la lista de plugins y la tabla de informe ahora usan la zona horaria del sitio (wp_date() en lugar de date_i18n()).
* La URL de la página de administración ahora usa el slug en inglés (tools.php?page=wp-plugin-health-check en lugar de plugin-zustandspruefung).
* Se eliminó del repositorio el antiguo Plugin Update Checker v5.7 sin uso (el plugin carga la v6.x desde lib/).
* Comentario de código traducido al inglés.

= 1.5.8 =
* Añadidas traducciones al español, portugués (Brasil), neerlandés, polaco, japonés y chino (simplificado).

= 1.5.7 =
* El inglés es ahora el idioma de origen y el nombre mostrado es «Plugin Health Check» (alemán, danés, italiano y francés como traducciones); el comprobador de actualizaciones pasa a la versión 6.x y la ventana «Ver detalles» ahora también recurre al mismo idioma (p. ej., de_AT muestra el texto en alemán).

= 1.5.6 =
* El comprobador de actualizaciones ahora solo se carga en el backend, en cron y en WP-CLI; el frontend ya no carga los archivos del actualizador en cada solicitud.

= 1.5.5 =
* El correo de notificación ahora también informa de WordPress o PHP obsoletos (estado «acción necesaria» en la tabla «Entorno»), no solo de plugins críticos. Igual que con los plugins, se aplica «solo cuando hay nuevos hallazgos».

= 1.5.4 =
* La página del informe muestra ahora WordPress y PHP como una tabla «Entorno» con versión, versión recomendada, estado y hallazgo (fuente: WordPress.org, igual que Salud del sitio; sin hosts adicionales).

= 1.5.3 =
* La página del informe muestra ahora la versión de WordPress y PHP del sitio junto a la hora de la última comprobación.

= 1.5.2 =
* El correo de notificación incluye ahora también la versión de WordPress y PHP del sitio.

= 1.5.1 =
* El enlace «Página del plugin» (lista de plugins y ventana de detalles) apunta ahora al repositorio de GitHub en lugar de chesi.net (cabecera «Plugin URI»).

Las notas de versiones anteriores están en el [historial de commits de GitHub](https://github.com/Michele64/wp-plugin-health-check/commits/main).
