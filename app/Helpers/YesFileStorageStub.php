<?php

class YesFileStorage
{
    public static function on($disk)
    {
        return \Illuminate\Support\Facades\Storage::disk($disk);
    }
}