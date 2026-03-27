<?php

class YesAuthority
{
    public static function check($permission)
    {
        return true;
    }
}

class YesSecurity
{
    public static function encrypt($data)
    {
        return encrypt($data);
    }

    public static function decrypt($data)
    {
        return decrypt($data);
    }

    /**
     * Get UUID
     *
     * @return string
     *------------------------------------------------------------------------ */
    public static function generateUid()
    {
        try {
            // Generate a version 4 UUID object
            $uuid4 = \Ramsey\Uuid\Uuid::uuid4();

            return $uuid4->toString();
        } catch (\Exception $e) {
            // Some dependency was not met
            $generatedString = md5(uniqid(rand(), true));

            return implode('-', str_split($generatedString, 7));
        }
    }

    /**
     * Generate token
     *
     * @return string
     *------------------------------------------------------------------------ */
    public static function generateToken()
    {
        return str_replace('-', '', self::generateUid());
    }
}