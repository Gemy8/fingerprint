protected static function bootBelongsToCompany()
{
    static::creating(function ($model) {
        $model->company_id = auth()->user()->company_id;
    });

    static::addGlobalScope('company', function ($query) {
        $query->where('company_id', auth()->user()->company_id);
    });
}