<?php

namespace App\Helper;

use Carbon\Carbon;

class Helper {

    public static function arreglarFecha($vfecha)
    {
        $fch=explode("/",$vfecha);
        $tfecha=$fch[2]."/".$fch[1]."/".$fch[0];
        return $tfecha;
    }

    public static function checkFechaRango($date_start, $date_end, $date_now)
    {
        $date_start = strtotime($date_start);
        $date_end = strtotime($date_end);
        $date_now = strtotime($date_now);
        if (($date_now >= $date_start) && ($date_now <= $date_end))
            return 0;
        return 1;
    }

    public static function getEstadoNormal($data)
    {
        $array = self::getDataEstadoNormal();
        $retorno = $array[$data];
        return $retorno;
    }

    public static function getDataEstadoNormal()
    {
        $data = array(
            1 => "Activo",
            0 => "Inactivo"
        );
        return $data;
    }

    public static function convertMinutos($tiempo_respuesta)
    {
        $tiempo = intval($tiempo_respuesta);

        if ($tiempo <= 0) {
            return 'No aplica';
        } elseif ($tiempo >= 1440) { // 1440 minutos es 1 día
            $dias = floor($tiempo / 1440);
            $horas_restantes = floor(($tiempo % 1440) / 60); // Resto de las horas
            return $dias . ' días' . ($horas_restantes > 0 ? ', ' . $horas_restantes . ' horas' : '');
        } elseif ($tiempo >= 60) { // 60 minutos es 1 hora
            $horas = floor($tiempo / 60);
            $minutos_restantes = $tiempo % 60;
            return $horas . ' horas' . ($minutos_restantes > 0 ? ', ' . $minutos_restantes . ' minutos' : '');
        } else {
            return $tiempo . ' minutos';
        }
    }

    public static function tiempoRestante($fecha_limite_respuesta)
    {
        $fecha_limite_respuesta = Carbon::parse($fecha_limite_respuesta);
        $fecha_actual = Carbon::now();

        if ($fecha_actual->greaterThan($fecha_limite_respuesta)) {
            // Calcular el tiempo transcurrido desde la fecha límite
            $diff = $fecha_limite_respuesta->diff($fecha_actual);

            $tiempo_transcurrido = '';

            if ($diff->d > 0) {
                $tiempo_transcurrido .= "{$diff->d} días";
            }

            if ($diff->h > 0) {
                $tiempo_transcurrido .= ($tiempo_transcurrido ? ', ' : '') . "{$diff->h} horas";
            }

            if ($diff->i > 0 || !$tiempo_transcurrido) {
                $tiempo_transcurrido .= ($tiempo_transcurrido ? ', ' : '') . "{$diff->i} minutos";
            }

            return "RETRASADO HACE: $tiempo_transcurrido";
        } else {
            // Calcular el tiempo restante
            $diff = $fecha_actual->diff($fecha_limite_respuesta);

            $tiempo_restante = '';

            if ($diff->d > 0) {
                $tiempo_restante .= "{$diff->d} días";
            }

            if ($diff->h > 0) {
                $tiempo_restante .= ($tiempo_restante ? ', ' : '') . "{$diff->h} horas";
            }

            if ($diff->i > 0 || !$tiempo_restante) {
                $tiempo_restante .= ($tiempo_restante ? ', ' : '') . "{$diff->i} minutos";
            }

            return "RESTANTE: $tiempo_restante";
        }
    }

}
