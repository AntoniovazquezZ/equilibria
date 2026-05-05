<template>
    <AppLayout title="Calorías">
        <div class="p-6 max-w-7xl mx-auto">
            <div class="mb-6">
                <h1 class="text-3xl font-bold text-gray-900 mb-2">Seguimiento de Calorías</h1>
                <p class="text-gray-600 dark:text-gray-400">Controla tu alimentación y macronutrientes</p>
            </div>

            <!-- Goal Summary Card -->
            <div class="mb-6">
                <Card v-if="calorieGoal">
                    <template #title>
                        <div class="flex items-center justify-between">
                            <span>Meta Calórica Actual</span>
                            <Tag
                                v-if="calorieGoal.created_at"
                                :value="formatGoalDate(calorieGoal.created_at)"
                                severity="info"
                            />
                        </div>
                    </template>
                    <template #content>
                        <div class="grid grid-cols-4 gap-4">
                            <div class="text-center">
                                <div class="text-3xl font-bold text-indigo-600">{{ Math.round(calorieGoal.daily_calorie_goal) }}</div>
                                <div class="text-sm text-gray-600 dark:text-gray-400">Calorías</div>
                            </div>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-red-600">{{ Math.round(calorieGoal.protein_goal) }}g</div>
                                <div class="text-sm text-gray-600 dark:text-gray-400">Proteína</div>
                            </div>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-orange-600">{{ Math.round(calorieGoal.carbs_goal) }}g</div>
                                <div class="text-sm text-gray-600 dark:text-gray-400">Carbohidratos</div>
                            </div>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-yellow-600">{{ Math.round(calorieGoal.fat_goal) }}g</div>
                                <div class="text-sm text-gray-600 dark:text-gray-400">Grasas</div>
                            </div>
                        </div>
                    </template>
                </Card>
                <Card v-else>
                    <template #content>
                        <div class="text-center py-8 text-gray-500">
                            No tienes una meta calórica configurada. Crea una en la sección de abajo.
                        </div>
                    </template>
                </Card>
            </div>

            <!-- Tabs -->
            <TabView>
                <!-- Diet Planner -->
                <TabPanel header="Dieta">
                    <div class="space-y-6">
                        <!-- No Goal Warning -->
                        <Message v-if="!calorieGoal" severity="warn" :closable="false">
                            Necesitas configurar una meta calórica primero. Ve a la pestaña "Metas Calóricas" para crear una.
                        </Message>

                        <!-- Summary Cards -->
                        <div v-if="calorieGoal" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <!-- Calories Card -->
                            <Card>
                                <template #content>
                                    <div class="text-center">
                                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-2">Calorías</div>
                                        <div class="text-2xl font-bold text-indigo-600 mb-1">
                                            {{ Math.round(dietTotals.calories) }} / {{ Math.round(calorieGoal.daily_calorie_goal) }}
                                        </div>
                                        <ProgressBar
                                            :value="dietCalorieProgress"
                                            :showValue="false"
                                            :severity="getProgressSeverity(dietCalorieProgress)"
                                            class="h-2"
                                        />
                                        <div class="text-xs text-gray-500 mt-1">
                                            {{ dietCalorieProgress > 100 ? '+' : '' }}{{ Math.round(dietTotals.calories - calorieGoal.daily_calorie_goal) }} kcal
                                        </div>
                                    </div>
                                </template>
                            </Card>

                            <!-- Protein Card -->
                            <Card>
                                <template #content>
                                    <div class="text-center">
                                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-2">Proteína</div>
                                        <div class="text-2xl font-bold text-red-600 mb-1">
                                            {{ Math.round(dietTotals.protein) }} / {{ Math.round(calorieGoal.protein_goal) }}g
                                        </div>
                                        <ProgressBar
                                            :value="dietProteinProgress"
                                            :showValue="false"
                                            :severity="getProgressSeverity(dietProteinProgress)"
                                            class="h-2"
                                        />
                                        <div class="text-xs text-gray-500 mt-1">
                                            {{ dietProteinProgress > 100 ? '+' : '' }}{{ Math.round(dietTotals.protein - calorieGoal.protein_goal) }}g
                                        </div>
                                    </div>
                                </template>
                            </Card>

                            <!-- Carbs Card -->
                            <Card>
                                <template #content>
                                    <div class="text-center">
                                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-2">Carbohidratos</div>
                                        <div class="text-2xl font-bold text-orange-600 mb-1">
                                            {{ Math.round(dietTotals.carbs) }} / {{ Math.round(calorieGoal.carbs_goal) }}g
                                        </div>
                                        <ProgressBar
                                            :value="dietCarbsProgress"
                                            :showValue="false"
                                            :severity="getProgressSeverity(dietCarbsProgress)"
                                            class="h-2"
                                        />
                                        <div class="text-xs text-gray-500 mt-1">
                                            {{ dietCarbsProgress > 100 ? '+' : '' }}{{ Math.round(dietTotals.carbs - calorieGoal.carbs_goal) }}g
                                        </div>
                                    </div>
                                </template>
                            </Card>

                            <!-- Fat Card -->
                            <Card>
                                <template #content>
                                    <div class="text-center">
                                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-2">Grasas</div>
                                        <div class="text-2xl font-bold text-yellow-600 mb-1">
                                            {{ Math.round(dietTotals.fat) }} / {{ Math.round(calorieGoal.fat_goal) }}g
                                        </div>
                                        <ProgressBar
                                            :value="dietFatProgress"
                                            :showValue="false"
                                            :severity="getProgressSeverity(dietFatProgress)"
                                            class="h-2"
                                        />
                                        <div class="text-xs text-gray-500 mt-1">
                                            {{ dietFatProgress > 100 ? '+' : '' }}{{ Math.round(dietTotals.fat - calorieGoal.fat_goal) }}g
                                        </div>
                                    </div>
                                </template>
                            </Card>
                        </div>

                        <!-- Food List Section -->
                        <Card v-if="calorieGoal">
                            <template #title>
                                <div class="flex items-center justify-between">
                                    <span>Planificador de Dieta</span>
                                    <div class="flex gap-2">
                                        <Button
                                            @click="showSaveDietPlanDialog = true"
                                            label="Guardar Planificación"
                                            icon="pi pi-save"
                                            severity="info"
                                            size="small"
                                            :disabled="!hasItemsWithQuantity"
                                        />
                                        <Button
                                            @click="optimizeDietWithAI"
                                            label="Optimizar con IA"
                                            :icon="optimizingDiet ? 'pi pi-spin pi-spinner' : 'pi pi-sparkles'"
                                            severity="success"
                                            size="small"
                                            :loading="optimizingDiet"
                                            :disabled="!calorieGoal"
                                        />
                                        <Button
                                            @click="clearAllQuantities"
                                            label="Limpiar Todo"
                                            icon="pi pi-times"
                                            severity="secondary"
                                            outlined
                                            size="small"
                                        />
                                    </div>
                                </div>
                            </template>
                            <template #content>
                                <div class="space-y-4">
                                    <div v-if="sortedDietItems.length === 0" class="text-center py-8 text-gray-500">
                                        No hay alimentos en la base de datos. Agrega alimentos en la pestaña "Base de Alimentos".
                                    </div>

                                    <div v-for="(item, index) in sortedDietItems" :key="item.food_id" class="border border-gray-200 dark:border-gray-100 rounded-lg p-4 hover:bg-gray-50 dark:hover:bg-gray-100 transition-colors">
                                        <div class="space-y-3">
                                            <!-- Food Header -->
                                            <div class="flex items-start justify-between">
                                                <div class="flex-1">
                                                    <div class="flex items-center gap-2">
                                                        <h4 class="font-semibold text-gray-900 dark:text-gray-600">{{ item.food.name }}</h4>
                                                        <i v-if="item.food.is_favorite" class="pi pi-star-fill text-yellow-500 text-sm"></i>
                                                    </div>
                                                    <p v-if="item.food.brand" class="text-xs text-gray-500">{{ item.food.brand }}</p>
                                                    <p class="text-xs text-gray-500 mt-1">
                                                        Por {{ item.food.serving_size }}g: {{ item.food.calories }} kcal | P: {{ item.food.protein }}g | C: {{ item.food.carbs }}g | G: {{ item.food.fat }}g
                                                    </p>
                                                </div>
                                            </div>

                                            <!-- Slider -->
                                            <div class="space-y-2">
                                                <div class="flex items-center justify-between">
                                                    <label class="text-sm font-medium text-gray-700 dark:text-gray-500">Cantidad: {{ item.quantity }}g</label>
                                                    <Button
                                                        v-if="item.quantity > 0"
                                                        @click="item.quantity = 0"
                                                        icon="pi pi-times"
                                                        severity="danger"
                                                        text
                                                        rounded
                                                        size="small"
                                                        v-tooltip.top="'Resetear'"
                                                    />
                                                </div>
                                                <Slider
                                                    v-model="item.quantity"
                                                    :min="0"
                                                    :max="1000"
                                                    :step="1"
                                                    class="w-full"
                                                />
                                            </div>

                                            <!-- Calculated Macros -->
                                            <div v-if="item.quantity > 0" class="bg-gray-100 dark:bg-gray-50 rounded p-3">
                                                <div v-if="calculateItemMacros(item.food, item.quantity)" class="grid grid-cols-4 gap-2 text-sm">
                                                    <div class="text-center">
                                                        <div class="font-semibold text-indigo-600">{{ calculateItemMacros(item.food, item.quantity).calories }}</div>
                                                        <div class="text-xs text-gray-600 dark:text-gray-400">kcal</div>
                                                    </div>
                                                    <div class="text-center">
                                                        <div class="font-semibold text-red-600">{{ calculateItemMacros(item.food, item.quantity).protein }}g</div>
                                                        <div class="text-xs text-gray-600 dark:text-gray-400">Proteína</div>
                                                    </div>
                                                    <div class="text-center">
                                                        <div class="font-semibold text-orange-600">{{ calculateItemMacros(item.food, item.quantity).carbs }}g</div>
                                                        <div class="text-xs text-gray-600 dark:text-gray-400">Carbos</div>
                                                    </div>
                                                    <div class="text-center">
                                                        <div class="font-semibold text-yellow-600">{{ calculateItemMacros(item.food, item.quantity).fat }}g</div>
                                                        <div class="text-xs text-gray-600 dark:text-gray-400">Grasas</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </Card>

                        <!-- Saved Diet Plans -->
                        <Card v-if="calorieGoal">
                            <template #title>Planificaciones Guardadas</template>
                            <template #content>
                                <DataTable
                                    :value="savedDietPlans"
                                    :paginator="true"
                                    :rows="5"
                                    :loading="loadingDietPlans"
                                    stripedRows
                                    sortField="created_at"
                                    :sortOrder="-1"
                                >
                                    <Column header="" style="width: 3rem">
                                        <template #body="slotProps">
                                            <RadioButton
                                                :value="slotProps.data.id"
                                                :modelValue="slotProps.data.is_active ? slotProps.data.id : null"
                                                @click="setActiveDietPlan(slotProps.data)"
                                            />
                                        </template>
                                    </Column>
                                    <Column field="name" header="Nombre" :sortable="true">
                                        <template #body="slotProps">
                                            <div class="flex items-center gap-2">
                                                <span class="font-semibold">{{ slotProps.data.name }}</span>
                                                <Tag v-if="slotProps.data.is_active" value="Activo" severity="success" />
                                            </div>
                                        </template>
                                    </Column>
                                    <Column field="total_calories" header="Calorías" :sortable="true">
                                        <template #body="slotProps">
                                            <span class="font-semibold text-indigo-600">{{ Math.round(slotProps.data.total_calories) }} kcal</span>
                                        </template>
                                    </Column>
                                    <Column field="total_protein" header="Proteína" :sortable="true">
                                        <template #body="slotProps">
                                            <span class="text-red-600">{{ Math.round(slotProps.data.total_protein) }}g</span>
                                        </template>
                                    </Column>
                                    <Column field="total_carbs" header="Carbohidratos" :sortable="true">
                                        <template #body="slotProps">
                                            <span class="text-orange-600">{{ Math.round(slotProps.data.total_carbs) }}g</span>
                                        </template>
                                    </Column>
                                    <Column field="total_fat" header="Grasas" :sortable="true">
                                        <template #body="slotProps">
                                            <span class="text-yellow-600">{{ Math.round(slotProps.data.total_fat) }}g</span>
                                        </template>
                                    </Column>
                                    <Column field="created_at" header="Fecha" :sortable="true">
                                        <template #body="slotProps">
                                            {{ formatDate(slotProps.data.created_at) }}
                                        </template>
                                    </Column>
                                    <Column header="Acciones" style="width: 10rem">
                                        <template #body="slotProps">
                                            <div class="flex gap-2">
                                                <Button
                                                    @click="loadDietPlan(slotProps.data)"
                                                    icon="pi pi-download"
                                                    severity="info"
                                                    text
                                                    rounded
                                                    v-tooltip.top="'Cargar'"
                                                />
                                                <Button
                                                    @click="confirmDeleteDietPlan(slotProps.data)"
                                                    icon="pi pi-trash"
                                                    severity="danger"
                                                    text
                                                    rounded
                                                    v-tooltip.top="'Eliminar'"
                                                />
                                            </div>
                                        </template>
                                    </Column>
                                    <template #empty>
                                        <div class="text-center py-8 text-gray-500">
                                            No hay planificaciones guardadas. Configura tu dieta y guárdala para reutilizarla.
                                        </div>
                                    </template>
                                </DataTable>
                            </template>
                        </Card>
                    </div>
                </TabPanel>

                <!-- Calorie Goals -->
                <TabPanel header="Metas Calóricas">
                    <div class="space-y-4">
                        <Card v-if="calorieGoal">
                            <template #title>
                                <div class="flex items-center justify-between">
                                    <span class="text-lg font-semibold">Meta Calórica</span>
                                    <Button
                                        @click="editGoal(calorieGoal)"
                                        label="Editar"
                                        icon="pi pi-pencil"
                                        text
                                        size="small"
                                    />
                                </div>
                            </template>
                            <template #content>
                                <div class="space-y-6">
                                    <!-- Meta Principal -->
                                    <div class="border-l-4 border-gray-900 dark:border-gray-100 pl-4">
                                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">Meta diaria</div>
                                        <div class="text-4xl font-bold">{{ Math.round(calorieGoal.daily_calorie_goal) }} <span class="text-xl text-gray-600">kcal</span></div>
                                        <div class="mt-2 text-sm text-gray-600">
                                            {{ objectiveLabel(calorieGoal.objective) }} • {{ calorieGoal.current_weight }} kg
                                            <span v-if="calorieGoal.target_weight"> → {{ calorieGoal.target_weight }} kg</span>
                                        </div>
                                    </div>

                                    <Divider />

                                    <!-- Macros -->
                                    <div>
                                        <h4 class="text-sm font-semibold mb-3 text-gray-700 dark:text-gray-300">Macronutrientes</h4>
                                        <div class="space-y-3">
                                            <div class="flex items-center justify-between py-2 border-b border-gray-200 dark:border-gray-700">
                                                <div class="flex items-center gap-3">
                                                    <span class="text-sm text-gray-600 dark:text-gray-400 w-28">Proteína</span>
                                                    <span class="text-lg font-semibold">{{ Math.round(calorieGoal.protein_goal) }} g</span>
                                                </div>
                                                <div class="text-right">
                                                    <div class="text-sm text-gray-600">{{ Math.round((calorieGoal.protein_goal * 4 / calorieGoal.daily_calorie_goal) * 100) }}%</div>
                                                    <div class="text-xs text-gray-500">{{ Math.round(calorieGoal.protein_goal * 4) }} kcal</div>
                                                </div>
                                            </div>
                                            <div class="flex items-center justify-between py-2 border-b border-gray-200 dark:border-gray-700">
                                                <div class="flex items-center gap-3">
                                                    <span class="text-sm text-gray-600 dark:text-gray-400 w-28">Carbohidratos</span>
                                                    <span class="text-lg font-semibold">{{ Math.round(calorieGoal.carbs_goal) }} g</span>
                                                </div>
                                                <div class="text-right">
                                                    <div class="text-sm text-gray-600">{{ Math.round((calorieGoal.carbs_goal * 4 / calorieGoal.daily_calorie_goal) * 100) }}%</div>
                                                    <div class="text-xs text-gray-500">{{ Math.round(calorieGoal.carbs_goal * 4) }} kcal</div>
                                                </div>
                                            </div>
                                            <div class="flex items-center justify-between py-2">
                                                <div class="flex items-center gap-3">
                                                    <span class="text-sm text-gray-600 dark:text-gray-400 w-28">Grasas</span>
                                                    <span class="text-lg font-semibold">{{ Math.round(calorieGoal.fat_goal) }} g</span>
                                                </div>
                                                <div class="text-right">
                                                    <div class="text-sm text-gray-600">{{ Math.round((calorieGoal.fat_goal * 9 / calorieGoal.daily_calorie_goal) * 100) }}%</div>
                                                    <div class="text-xs text-gray-500">{{ Math.round(calorieGoal.fat_goal * 9) }} kcal</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <Divider />

                                    <!-- Desglose TDEE -->
                                    <div>
                                        <h4 class="text-sm font-semibold mb-3 text-gray-700 dark:text-gray-300">Desglose energético (TDEE)</h4>
                                        <div class="space-y-2 text-sm">
                                            <div class="flex justify-between">
                                                <span class="text-gray-600 dark:text-gray-400">BMR (metabolismo basal)</span>
                                                <span class="font-mono">{{ Math.round(Number(calorieGoal.bmr) || 0) }} kcal</span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span class="text-gray-600 dark:text-gray-400">NEAT (actividad diaria)</span>
                                                <span class="font-mono">{{ Math.round(Number(calorieGoal.neat_calories) || 0) }} kcal</span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span class="text-gray-600 dark:text-gray-400">TEA (ejercicio)</span>
                                                <span class="font-mono">{{ Math.round(Number(calorieGoal.tea_calories) || 0) }} kcal</span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span class="text-gray-600 dark:text-gray-400">TEF (digestión ~10%)</span>
                                                <span class="font-mono">{{ Math.round((Number(calorieGoal.bmr) + Number(calorieGoal.neat_calories) + Number(calorieGoal.tea_calories)) * 0.10) }} kcal</span>
                                            </div>
                                            <div class="flex justify-between pt-2 border-t border-gray-300 dark:border-gray-600 font-semibold">
                                                <span>TDEE Total</span>
                                                <span class="font-mono">{{ Math.round(calorieGoal.tdee) }} kcal</span>
                                            </div>
                                            <div v-if="calorieGoal.deficit_surplus !== 0" class="flex justify-between text-xs text-gray-600 dark:text-gray-400">
                                                <span>Ajuste ({{ calorieGoal.objective === 'lose' ? 'déficit' : 'superávit' }})</span>
                                                <span class="font-mono">{{ calorieGoal.deficit_surplus > 0 ? '+' : '' }}{{ Math.round(calorieGoal.deficit_surplus) }} kcal</span>
                                            </div>
                                        </div>
                                        <div v-if="calorieGoal.metabolic_adaptation_factor && calorieGoal.metabolic_adaptation_factor < 1" class="mt-3 p-3 bg-gray-100 dark:bg-gray-800 rounded text-xs text-gray-600 dark:text-gray-400">
                                            Factor de adaptación metabólica: {{ calorieGoal.metabolic_adaptation_factor.toFixed(3) }}
                                        </div>
                                    </div>

                                    <Divider />

                                    <!-- Info Personal -->
                                    <div>
                                        <h4 class="text-sm font-semibold mb-3 text-gray-700 dark:text-gray-300">Información</h4>
                                        <div class="grid grid-cols-2 md:grid-cols-3 gap-x-4 gap-y-2 text-sm">
                                            <div class="flex justify-between">
                                                <span class="text-gray-600 dark:text-gray-400">Género</span>
                                                <span>{{ calorieGoal.gender === 'male' ? 'Hombre' : calorieGoal.gender === 'female' ? 'Mujer' : 'Otro' }}</span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span class="text-gray-600 dark:text-gray-400">Edad</span>
                                                <span>{{ calorieGoal.age }} años</span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span class="text-gray-600 dark:text-gray-400">Altura</span>
                                                <span>{{ calorieGoal.height }} cm</span>
                                            </div>
                                            <div v-if="calorieGoal.body_fat_percentage" class="flex justify-between">
                                                <span class="text-gray-600 dark:text-gray-400">% Grasa</span>
                                                <span>{{ calorieGoal.body_fat_percentage }}%</span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span class="text-gray-600 dark:text-gray-400">Sesiones</span>
                                                <span>{{ calorieGoal.weekly_training_sessions }}/sem</span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span class="text-gray-600 dark:text-gray-400">Actividad</span>
                                                <span>{{ calorieGoal.daily_steps_level === 'sedentary' ? 'Sedentario' : calorieGoal.daily_steps_level === 'moderate' ? 'Moderado' : 'Muy activo' }}</span>
                                            </div>
                                            <div v-if="calorieGoal.progress_rate_kg" class="flex justify-between">
                                                <span class="text-gray-600 dark:text-gray-400">Progreso</span>
                                                <span>{{ calorieGoal.progress_rate_kg }} kg/sem</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </Card>

                        <Button
                            v-if="!calorieGoal"
                            @click="showGoalDialog = true"
                            label="Crear Meta Calórica"
                            icon="pi pi-plus"
                            severity="success"
                            size="large"
                        />

                        <!-- Goal Info -->
                        <Card>
                            <template #title>Información sobre Metas</template>
                            <template #content>
                                <div class="space-y-2 text-sm text-gray-700 dark:text-gray-300">
                                    <p><strong>Déficit:</strong> Consume menos calorías que tu gasto para perder peso (recomendado: -300 a -500 kcal/día)</p>
                                    <p><strong>Mantenimiento:</strong> Consume las mismas calorías que gastas para mantener tu peso actual</p>
                                    <p><strong>Superávit (Volumen):</strong> Consume más calorías que tu gasto para ganar masa muscular (recomendado: +300 a +500 kcal/día)</p>
                                </div>
                            </template>
                        </Card>
                    </div>
                </TabPanel>

                <!-- Body Measurements -->
                <TabPanel header="Medidas y Peso">
                    <div class="space-y-4">
                        <div class="flex justify-between items-center mb-4">
                            <h2 class="text-xl font-semibold">Registro de Mediciones</h2>
                            <Button
                                @click="showMeasurementDialog = true"
                                label="Agregar Medición"
                                icon="pi pi-plus"
                                severity="success"
                            />
                        </div>

                        <DataTable
                            :value="bodyMeasurements"
                            :paginator="true"
                            :rows="10"
                            :rowsPerPageOptions="[5, 10, 20]"
                            stripedRows
                            sortField="measurement_date"
                            :sortOrder="-1"
                        >
                            <Column field="measurement_date" header="Fecha" :sortable="true">
                                <template #body="slotProps">
                                    {{ formatDate(slotProps.data.measurement_date) }}
                                </template>
                            </Column>
                            <Column field="weight" header="Peso">
                                <template #body="slotProps">
                                    <span class="font-semibold">{{ slotProps.data.weight }} kg</span>
                                </template>
                            </Column>
                            <Column field="biceps" header="Bíceps">
                                <template #body="slotProps">
                                    {{ slotProps.data.biceps ? slotProps.data.biceps + ' cm' : '-' }}
                                </template>
                            </Column>
                            <Column field="forearm" header="Antebrazo">
                                <template #body="slotProps">
                                    {{ slotProps.data.forearm ? slotProps.data.forearm + ' cm' : '-' }}
                                </template>
                            </Column>
                            <Column field="chest" header="Pecho">
                                <template #body="slotProps">
                                    {{ slotProps.data.chest ? slotProps.data.chest + ' cm' : '-' }}
                                </template>
                            </Column>
                            <Column field="waist" header="Cintura">
                                <template #body="slotProps">
                                    {{ slotProps.data.waist ? slotProps.data.waist + ' cm' : '-' }}
                                </template>
                            </Column>
                            <Column field="thigh" header="Muslo">
                                <template #body="slotProps">
                                    {{ slotProps.data.thigh ? slotProps.data.thigh + ' cm' : '-' }}
                                </template>
                            </Column>
                            <Column field="calf" header="Pantorrilla">
                                <template #body="slotProps">
                                    {{ slotProps.data.calf ? slotProps.data.calf + ' cm' : '-' }}
                                </template>
                            </Column>
                            <Column header="Acciones">
                                <template #body="slotProps">
                                    <div class="flex gap-2">
                                        <Button
                                            @click="editMeasurement(slotProps.data)"
                                            icon="pi pi-pencil"
                                            severity="info"
                                            text
                                            rounded
                                        />
                                        <Button
                                            @click="confirmDeleteMeasurement(slotProps.data)"
                                            icon="pi pi-trash"
                                            severity="danger"
                                            text
                                            rounded
                                        />
                                    </div>
                                </template>
                            </Column>
                            <template #empty>
                                <div class="text-center py-8 text-gray-500">
                                    No hay mediciones registradas. Agrega tu primera medición.
                                </div>
                            </template>
                        </DataTable>
                    </div>
                </TabPanel>

                <!-- Food Database -->
                <TabPanel header="Base de Alimentos">
                    <div class="space-y-4">
                        <div class="flex justify-between items-center mb-4">
                            <h2 class="text-xl font-semibold">Base de Alimentos</h2>
                            <Button
                                @click="showFoodDialog = true"
                                label="Nuevo Alimento"
                                icon="pi pi-plus"
                                severity="success"
                            />
                        </div>

                        <DataTable
                            :value="foodsList"
                            :paginator="true"
                            :rows="10"
                            :rowsPerPageOptions="[5, 10, 20]"
                            stripedRows
                            sortField="name"
                            :sortOrder="1"
                        >
                            <Column field="name" header="Nombre" :sortable="true">
                                <template #body="slotProps">
                                    <div>
                                        <div class="font-semibold">{{ slotProps.data.name }}</div>
                                        <div v-if="slotProps.data.brand" class="text-xs text-gray-500">{{ slotProps.data.brand }}</div>
                                    </div>
                                </template>
                            </Column>
                            <Column field="is_favorite" header="Favorito" :sortable="true">
                                <template #body="slotProps">
                                    <i v-if="slotProps.data.is_favorite" class="pi pi-star-fill text-yellow-500"></i>
                                    <i v-else class="pi pi-star text-gray-300"></i>
                                </template>
                            </Column>
                            <Column field="serving_size" header="Porción" :sortable="true">
                                <template #body="slotProps">
                                    {{ slotProps.data.serving_size }} g
                                </template>
                            </Column>
                            <Column field="calories" header="Calorías" :sortable="true">
                                <template #body="slotProps">
                                    <span class="font-semibold">{{ slotProps.data.calories }} kcal</span>
                                </template>
                            </Column>
                            <Column header="Macros">
                                <template #body="slotProps">
                                    <span class="text-sm">
                                        P: {{ slotProps.data.protein }}g | C: {{ slotProps.data.carbs }}g | G: {{ slotProps.data.fat }}g
                                    </span>
                                </template>
                            </Column>
                            <Column header="Acciones">
                                <template #body="slotProps">
                                    <div class="flex gap-2">
                                        <Button
                                            @click="toggleFavoriteFood(slotProps.data)"
                                            :icon="slotProps.data.is_favorite ? 'pi pi-star-fill' : 'pi pi-star'"
                                            :severity="slotProps.data.is_favorite ? 'warning' : 'secondary'"
                                            text
                                            rounded
                                            v-tooltip.top="slotProps.data.is_favorite ? 'Quitar de favoritos' : 'Marcar como favorito'"
                                        />
                                        <Button
                                            @click="editFoodItem(slotProps.data)"
                                            icon="pi pi-pencil"
                                            severity="info"
                                            text
                                            rounded
                                            v-tooltip.top="'Editar'"
                                        />
                                        <Button
                                            @click="confirmDeleteFoodItem(slotProps.data)"
                                            icon="pi pi-trash"
                                            severity="danger"
                                            text
                                            rounded
                                            v-tooltip.top="'Eliminar'"
                                        />
                                    </div>
                                </template>
                            </Column>
                            <template #empty>
                                <div class="text-center py-8 text-gray-500">
                                    No hay alimentos registrados. Agrega tu primer alimento.
                                </div>
                            </template>
                        </DataTable>
                    </div>
                </TabPanel>
            </TabView>

            <!-- Add/Edit Food Dialog (for food database) -->
            <Dialog v-model:visible="showFoodDialog" :header="editingFoodItem ? 'Editar Alimento' : 'Nuevo Alimento'" :modal="true" class="w-full md:w-1/2">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Nombre *</label>
                        <InputText v-model="foodItemForm.name" placeholder="Ej: Pechuga de pollo" class="w-full" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Marca (opcional)</label>
                        <InputText v-model="foodItemForm.brand" placeholder="Ej: Bachoco" class="w-full" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Tamaño de Porción (gramos) *</label>
                        <InputNumber v-model="foodItemForm.serving_size" :min="0.01" :step="1" suffix=" g" class="w-full" />
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-1">Calorías *</label>
                            <InputNumber v-model="foodItemForm.calories" :min="0" :step="1" suffix=" kcal" class="w-full" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Proteína (g) *</label>
                            <InputNumber v-model="foodItemForm.protein" :min="0" :step="0.1" :minFractionDigits="1" suffix=" g" class="w-full" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Carbohidratos (g) *</label>
                            <InputNumber v-model="foodItemForm.carbs" :min="0" :step="0.1" :minFractionDigits="1" suffix=" g" class="w-full" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Grasas (g) *</label>
                            <InputNumber v-model="foodItemForm.fat" :min="0" :step="0.1" :minFractionDigits="1" suffix=" g" class="w-full" />
                        </div>
                    </div>
                </div>
                <template #footer>
                    <Button label="Cancelar" @click="showFoodDialog = false; resetFoodItemForm();" severity="secondary" />
                    <Button :label="editingFoodItem ? 'Actualizar' : 'Guardar'" @click="saveFoodItem" severity="success" />
                </template>
            </Dialog>

            <!-- Add/Edit Food Dialog (for daily entries - legacy) -->
            <Dialog v-model:visible="showAddFoodDialog" :header="editingFood ? 'Editar Alimento' : 'Nuevo Alimento'" :modal="true" class="w-full md:w-1/2">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Nombre *</label>
                        <InputText v-model="foodForm.name" placeholder="Ej: Pechuga de pollo" class="w-full" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Marca (opcional)</label>
                        <InputText v-model="foodForm.brand" placeholder="Ej: Bachoco" class="w-full" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Tamaño de Porción (gramos) *</label>
                        <InputNumber v-model="foodForm.serving_size" :min="1" :step="10" suffix=" g" class="w-full" />
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-1">Calorías *</label>
                            <InputNumber v-model="foodForm.calories" :min="0" :step="1" suffix=" kcal" class="w-full" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Proteína (g) *</label>
                            <InputNumber v-model="foodForm.protein" :min="0" :step="0.1" :minFractionDigits="1" suffix=" g" class="w-full" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Carbohidratos (g) *</label>
                            <InputNumber v-model="foodForm.carbs" :min="0" :step="0.1" :minFractionDigits="1" suffix=" g" class="w-full" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Grasas (g) *</label>
                            <InputNumber v-model="foodForm.fat" :min="0" :step="0.1" :minFractionDigits="1" suffix=" g" class="w-full" />
                        </div>
                    </div>
                </div>
                <template #footer>
                    <Button label="Cancelar" @click="showAddFoodDialog = false" severity="secondary" />
                    <Button :label="editingFood ? 'Actualizar' : 'Guardar'" @click="saveFood" severity="success" />
                </template>
            </Dialog>

            <!-- Add/Edit Entry Dialog -->
            <Dialog v-model:visible="showAddEntryDialog" :header="editingEntry ? 'Editar Registro' : 'Agregar Alimento'" :modal="true" class="w-full md:w-1/2">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Alimento *</label>
                        <Dropdown
                            v-model="entryForm.food_id"
                            :options="foods"
                            optionLabel="name"
                            optionValue="id"
                            placeholder="Selecciona un alimento"
                            filter
                            class="w-full"
                            :disabled="editingEntry !== null"
                        />
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Comida *</label>
                        <Dropdown
                            v-model="entryForm.meal_type"
                            :options="mealTypes"
                            optionLabel="label"
                            optionValue="value"
                            placeholder="Selecciona tipo de comida"
                            class="w-full"
                        />
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Cantidad (gramos) *</label>
                        <InputNumber v-model="entryForm.quantity" :min="1" :step="10" suffix=" g" class="w-full" />
                    </div>
                </div>
                <template #footer>
                    <Button label="Cancelar" @click="showAddEntryDialog = false" severity="secondary" />
                    <Button :label="editingEntry ? 'Actualizar' : 'Agregar'" @click="saveEntry" severity="success" />
                </template>
            </Dialog>

            <!-- Goal Dialog -->
            <Dialog v-model:visible="showGoalDialog" :header="editingGoal ? 'Editar Meta' : 'Nueva Meta Calórica'" :modal="true" class="w-full md:w-[90%] lg:w-[80%] max-w-6xl">
                <div class="space-y-6">
                    <!-- Datos Personales -->
                    <Card>
                        <template #title>
                            <div class="flex items-center gap-2">
                                <i class="pi pi-user text-indigo-600"></i>
                                Datos Personales
                            </div>
                        </template>
                        <template #content>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-sm font-medium mb-1">Sexo *</label>
                                    <SelectButton v-model="goalForm.gender" :options="genderOptions" optionLabel="label" optionValue="value" @update:modelValue="calculateAllMetrics" class="w-full" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1">Edad (años) *</label>
                                    <InputNumber v-model="goalForm.age" :min="15" :max="100" :step="1" suffix=" años" @input="calculateAllMetrics" class="w-full" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1">Peso Actual (kg) *</label>
                                    <InputNumber v-model="goalForm.current_weight" :min="1" :step="0.1" :minFractionDigits="1" suffix=" kg" @input="calculateAllMetrics" class="w-full" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1">Estatura (cm) *</label>
                                    <InputNumber v-model="goalForm.height" :min="100" :max="250" :step="1" suffix=" cm" @input="calculateAllMetrics" class="w-full" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1">% de Grasa Corporal (opcional)</label>
                                    <InputNumber v-model="goalForm.body_fat_percentage" :min="0" :max="100" :step="0.1" :minFractionDigits="1" suffix=" %" @input="calculateAllMetrics" class="w-full" />
                                    <div class="text-xs text-gray-500 mt-1">Si lo tienes, mejora la precisión</div>
                                </div>
                            </div>
                        </template>
                    </Card>

                    <!-- Historial y Tendencias -->
                    <Card>
                        <template #title>
                            <div class="flex items-center gap-2">
                                <i class="pi pi-history text-blue-600"></i>
                                Historial y Tendencias
                            </div>
                        </template>
                        <template #content>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium mb-2">¿Alguna vez has pesado más de 81 kg? *</label>
                                    <SelectButton v-model="goalForm.has_weighed_over_81kg" :options="[{label: 'Sí', value: true}, {label: 'No', value: false}]" optionLabel="label" optionValue="value" @update:modelValue="calculateAllMetrics" class="w-full" />
                                    <div class="text-xs text-gray-500 mt-1">Esto ayuda a ajustar por adaptación metabólica</div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-2">En las últimas semanas, tu peso ha estado: *</label>
                                    <SelectButton v-model="goalForm.recent_weight_trend" :options="recentWeightTrendOptions" optionLabel="label" optionValue="value" @update:modelValue="calculateAllMetrics" class="w-full" />
                                </div>
                            </div>
                        </template>
                    </Card>

                    <!-- Actividad y Entrenamiento -->
                    <Card>
                        <template #title>
                            <div class="flex items-center gap-2">
                                <i class="pi pi-bolt text-orange-600"></i>
                                Actividad y Entrenamiento
                            </div>
                        </template>
                        <template #content>
                            <div class="space-y-4">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium mb-2">Sesiones de entrenamiento por semana *</label>
                                        <SelectButton v-model="goalForm.weekly_training_sessions" :options="weeklyTrainingSessionsOptions" optionLabel="label" optionValue="value" @update:modelValue="calculateAllMetrics" class="w-full" />
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium mb-2">Tipo de Entrenamiento *</label>
                                        <SelectButton v-model="goalForm.training_type" :options="trainingTypeOptions" optionLabel="label" optionValue="value" @update:modelValue="calculateAllMetrics" class="w-full" />
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium mb-2">¿Qué tan activo eres durante el día? *</label>
                                    <Dropdown
                                        v-model="goalForm.daily_steps_level"
                                        :options="dailyStepsOptions"
                                        optionLabel="label"
                                        optionValue="value"
                                        @change="calculateAllMetrics"
                                        class="w-full"
                                    >
                                        <template #option="slotProps">
                                            <div>
                                                <div class="font-semibold">{{ slotProps.option.label }}</div>
                                                <div class="text-xs text-gray-500">{{ slotProps.option.description }}</div>
                                            </div>
                                        </template>
                                    </Dropdown>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium mb-2">Experiencia en pesas *</label>
                                        <Dropdown
                                            v-model="goalForm.weight_training_experience"
                                            :options="experienceLevelOptions"
                                            optionLabel="label"
                                            optionValue="value"
                                            @change="calculateAllMetrics"
                                            class="w-full"
                                        />
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium mb-2">Experiencia en cardio *</label>
                                        <Dropdown
                                            v-model="goalForm.cardio_experience"
                                            :options="experienceLevelOptions"
                                            optionLabel="label"
                                            optionValue="value"
                                            @change="calculateAllMetrics"
                                            class="w-full"
                                        />
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium mb-2">Nivel atlético *</label>
                                        <Dropdown
                                            v-model="goalForm.athletic_level"
                                            :options="athleticLevelOptions"
                                            optionLabel="label"
                                            optionValue="value"
                                            @change="calculateAllMetrics"
                                            class="w-full"
                                        />
                                    </div>
                                </div>
                            </div>
                        </template>
                    </Card>

                    <!-- Preferencias Nutricionales -->
                    <Card>
                        <template #title>
                            <div class="flex items-center gap-2">
                                <i class="pi pi-chart-pie text-green-600"></i>
                                Preferencias Nutricionales
                            </div>
                        </template>
                        <template #content>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium mb-2">Tipo de Dieta *</label>
                                    <Dropdown
                                        v-model="goalForm.diet_type"
                                        :options="dietTypeOptions"
                                        optionLabel="label"
                                        optionValue="value"
                                        @change="calculateAllMetrics"
                                        class="w-full"
                                    >
                                        <template #option="slotProps">
                                            <div>
                                                <div class="font-semibold">{{ slotProps.option.label }}</div>
                                                <div class="text-xs text-gray-500">{{ slotProps.option.description }}</div>
                                            </div>
                                        </template>
                                    </Dropdown>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-2">Preferencia Proteica *</label>
                                    <SelectButton v-model="goalForm.protein_preference" :options="proteinPreferenceOptions" optionLabel="label" optionValue="value" @update:modelValue="calculateAllMetrics" class="w-full" />
                                </div>
                            </div>
                        </template>
                    </Card>

                    <!-- Objetivo y Progreso -->
                    <Card>
                        <template #title>
                            <div class="flex items-center gap-2">
                                <i class="pi pi-flag text-purple-600"></i>
                                Objetivo y Ritmo de Progreso
                            </div>
                        </template>
                        <template #content>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium mb-2">Objetivo *</label>
                                    <SelectButton v-model="goalForm.objective" :options="objectiveOptions" optionLabel="label" optionValue="value" @update:modelValue="calculateAllMetrics" class="w-full" />
                                </div>
                                <div v-if="goalForm.objective !== 'maintain'">
                                    <label class="block text-sm font-medium mb-1">Ritmo de progreso (kg por semana)</label>
                                    <InputNumber v-model="goalForm.progress_rate_kg" :min="0" :max="3" :step="0.1" :minFractionDigits="1" suffix=" kg/semana" @input="calculateAllMetrics" class="w-full" />
                                    <div class="text-xs text-gray-500 mt-1">
                                        <strong>Recomendado:</strong><br>
                                        • Pérdida de peso: 0.5-1 kg/semana<br>
                                        • Ganancia de masa: 0.25-0.5 kg/semana
                                    </div>
                                </div>
                            </div>
                        </template>
                    </Card>

                    <!-- Resultados Calculados -->
                    <Card v-if="calculatedResults.bmr > 0" class="bg-gradient-to-br from-indigo-50 to-purple-50 dark:from-indigo-900/20 dark:to-purple-900/20">
                        <template #title>
                            <div class="flex items-center gap-2">
                                <i class="pi pi-chart-line text-indigo-600"></i>
                                Resultados Calculados
                            </div>
                        </template>
                        <template #content>
                            <div class="space-y-6">
                                <!-- Componentes del TDEE -->
                                <div>
                                    <h4 class="text-sm font-semibold mb-3 text-gray-700 dark:text-gray-300">Desglose del Gasto Calórico (TDEE)</h4>
                                    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                                        <div class="bg-white dark:bg-gray-800 p-3 rounded-lg text-center border border-gray-200">
                                            <div class="text-xs text-gray-500 mb-1">BMR</div>
                                            <div class="text-lg font-bold text-indigo-600">{{ calculatedResults.bmr }}</div>
                                            <div class="text-xs text-gray-400 mt-1">En reposo</div>
                                        </div>
                                        <div class="bg-white dark:bg-gray-800 p-3 rounded-lg text-center border border-gray-200">
                                            <div class="text-xs text-gray-500 mb-1">NEAT</div>
                                            <div class="text-lg font-bold text-blue-600">{{ Math.round(calculatedResults.neat_calories) }}</div>
                                            <div class="text-xs text-gray-400 mt-1">Pasos diarios</div>
                                        </div>
                                        <div class="bg-white dark:bg-gray-800 p-3 rounded-lg text-center border border-gray-200">
                                            <div class="text-xs text-gray-500 mb-1">TEA</div>
                                            <div class="text-lg font-bold text-orange-600">{{ Math.round(calculatedResults.tea_calories) }}</div>
                                            <div class="text-xs text-gray-400 mt-1">Ejercicio</div>
                                        </div>
                                        <div class="bg-white dark:bg-gray-800 p-3 rounded-lg text-center border border-gray-200">
                                            <div class="text-xs text-gray-500 mb-1">TEF</div>
                                            <div class="text-lg font-bold text-green-600">{{ Math.round((calculatedResults.bmr + calculatedResults.neat_calories + calculatedResults.tea_calories) * 0.10) }}</div>
                                            <div class="text-xs text-gray-400 mt-1">Digestión</div>
                                        </div>
                                        <div class="bg-gradient-to-br from-indigo-100 to-purple-100 dark:from-indigo-900/40 dark:to-purple-900/40 p-3 rounded-lg text-center border-2 border-purple-300">
                                            <div class="text-xs text-gray-600 dark:text-gray-300 mb-1 font-semibold">TDEE</div>
                                            <div class="text-lg font-bold text-purple-600">{{ calculatedResults.tdee }}</div>
                                            <div class="text-xs text-gray-500 mt-1">Total</div>
                                        </div>
                                    </div>
                                    <div class="mt-2 p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                                        <div class="flex items-center justify-between text-sm">
                                            <span class="text-gray-700 dark:text-gray-300">
                                                <i class="pi pi-info-circle text-blue-600 mr-2"></i>
                                                Factor de Adaptación Metabólica:
                                            </span>
                                            <span class="font-bold text-blue-600">{{ calculatedResults.metabolic_adaptation_factor.toFixed(3) }}</span>
                                        </div>
                                        <div class="text-xs text-gray-600 dark:text-gray-400 mt-1">
                                            {{ calculatedResults.metabolic_adaptation_factor < 1 ? 'Tu metabolismo está ligeramente adaptado (común tras déficit prolongado)' : 'Tu metabolismo está funcionando normalmente' }}
                                        </div>
                                    </div>
                                </div>

                                <!-- Métricas Principales -->
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="bg-white dark:bg-gray-800 p-4 rounded-lg shadow-sm border border-indigo-200">
                                        <div class="text-xs text-gray-600 dark:text-gray-400 uppercase tracking-wide mb-1">BMR</div>
                                        <div class="text-3xl font-bold text-indigo-600">{{ calculatedResults.bmr }}</div>
                                        <div class="text-xs text-gray-500 mt-1">kcal/día en reposo</div>
                                        <div class="text-xs text-gray-400 mt-2">{{ goalForm.body_fat_percentage ? 'Katch-McArdle' : 'Mifflin-St Jeor' }}</div>
                                    </div>
                                    <div class="bg-white dark:bg-gray-800 p-4 rounded-lg shadow-sm border border-green-200">
                                        <div class="text-xs text-gray-600 dark:text-gray-400 uppercase tracking-wide mb-1">TDEE</div>
                                        <div class="text-3xl font-bold text-green-600">{{ calculatedResults.tdee }}</div>
                                        <div class="text-xs text-gray-500 mt-1">kcal/día mantenimiento</div>
                                        <div class="text-xs text-gray-400 mt-2">BMR + NEAT + TEA + TEF</div>
                                    </div>
                                    <div class="bg-white dark:bg-gray-800 p-4 rounded-lg shadow-sm border border-purple-200">
                                        <div class="text-xs text-gray-600 dark:text-gray-400 uppercase tracking-wide mb-1">Meta Diaria</div>
                                        <div class="text-3xl font-bold text-purple-600">{{ calculatedResults.daily_calorie_goal }}</div>
                                        <div class="text-xs text-gray-500 mt-1">kcal/día objetivo</div>
                                        <div v-if="calculatedResults.deficit_surplus !== 0" class="text-xs text-gray-400 mt-2">
                                            {{ calculatedResults.deficit_surplus > 0 ? '+' : '' }}{{ Math.round(calculatedResults.deficit_surplus) }} kcal/día
                                        </div>
                                    </div>
                                </div>

                                <!-- Distribución de Macronutrientes -->
                                <div>
                                    <h4 class="text-sm font-semibold mb-3 text-gray-700 dark:text-gray-300">Distribución de Macronutrientes</h4>
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                        <!-- Proteína -->
                                        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg">
                                            <div class="flex items-center justify-between mb-2">
                                                <div class="flex items-center gap-2">
                                                    <div class="w-3 h-3 rounded-full bg-red-500"></div>
                                                    <span class="text-sm font-medium">Proteína</span>
                                                </div>
                                                <span class="text-xs text-gray-500">{{ proteinPercentage }}%</span>
                                            </div>
                                            <div class="text-2xl font-bold text-red-600">{{ calculatedResults.protein_goal }}g</div>
                                            <div class="text-xs text-gray-500 mt-1">{{ Math.round(calculatedResults.protein_goal * 4) }} kcal</div>
                                            <ProgressBar :value="proteinPercentage" :showValue="false" class="mt-2 h-2" color="bg-red-500" />
                                        </div>
                                        <!-- Carbohidratos -->
                                        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg">
                                            <div class="flex items-center justify-between mb-2">
                                                <div class="flex items-center gap-2">
                                                    <div class="w-3 h-3 rounded-full bg-orange-500"></div>
                                                    <span class="text-sm font-medium">Carbohidratos</span>
                                                </div>
                                                <span class="text-xs text-gray-500">{{ carbsPercentage }}%</span>
                                            </div>
                                            <div class="text-2xl font-bold text-orange-600">{{ calculatedResults.carbs_goal }}g</div>
                                            <div class="text-xs text-gray-500 mt-1">{{ Math.round(calculatedResults.carbs_goal * 4) }} kcal</div>
                                            <ProgressBar :value="carbsPercentage" :showValue="false" class="mt-2 h-2" />
                                        </div>
                                        <!-- Grasas -->
                                        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg">
                                            <div class="flex items-center justify-between mb-2">
                                                <div class="flex items-center gap-2">
                                                    <div class="w-3 h-3 rounded-full bg-yellow-500"></div>
                                                    <span class="text-sm font-medium">Grasas</span>
                                                </div>
                                                <span class="text-xs text-gray-500">{{ fatPercentage }}%</span>
                                            </div>
                                            <div class="text-2xl font-bold text-yellow-600">{{ calculatedResults.fat_goal }}g</div>
                                            <div class="text-xs text-gray-500 mt-1">{{ Math.round(calculatedResults.fat_goal * 9) }} kcal</div>
                                            <ProgressBar :value="fatPercentage" :showValue="false" class="mt-2 h-2" />
                                        </div>
                                    </div>
                                </div>

                                <!-- Barra de Distribución Total -->
                                <div>
                                    <h4 class="text-sm font-semibold mb-2 text-gray-700 dark:text-gray-300">Distribución Total</h4>
                                    <div class="flex h-8 rounded-lg overflow-hidden shadow-sm">
                                        <div class="bg-red-500 flex items-center justify-center text-white text-xs font-semibold" :style="{width: proteinPercentage + '%'}">
                                            {{ proteinPercentage > 10 ? proteinPercentage + '%' : '' }}
                                        </div>
                                        <div class="bg-orange-500 flex items-center justify-center text-white text-xs font-semibold" :style="{width: carbsPercentage + '%'}">
                                            {{ carbsPercentage > 10 ? carbsPercentage + '%' : '' }}
                                        </div>
                                        <div class="bg-yellow-500 flex items-center justify-center text-white text-xs font-semibold" :style="{width: fatPercentage + '%'}">
                                            {{ fatPercentage > 10 ? fatPercentage + '%' : '' }}
                                        </div>
                                    </div>
                                    <div class="flex justify-between mt-2 text-xs text-gray-600 dark:text-gray-400">
                                        <span><span class="inline-block w-2 h-2 rounded-full bg-red-500 mr-1"></span>Proteína</span>
                                        <span><span class="inline-block w-2 h-2 rounded-full bg-orange-500 mr-1"></span>Carbohidratos</span>
                                        <span><span class="inline-block w-2 h-2 rounded-full bg-yellow-500 mr-1"></span>Grasas</span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </Card>
                </div>
                <template #footer>
                    <Button label="Cancelar" @click="showGoalDialog = false" severity="secondary" />
                    <Button :label="editingGoal ? 'Actualizar' : 'Guardar'" @click="saveGoal" severity="success" />
                </template>
            </Dialog>

            <!-- Add/Edit Measurement Dialog -->
            <Dialog v-model:visible="showMeasurementDialog" :header="editingMeasurement ? 'Editar Medición' : 'Nueva Medición'" :modal="true" class="w-full md:w-1/2">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Fecha *</label>
                        <Calendar v-model="measurementForm.measurement_date" dateFormat="yy-mm-dd" showIcon class="w-full" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Peso (kg) *</label>
                        <InputNumber v-model="measurementForm.weight" :min="1" :step="0.1" :minFractionDigits="1" suffix=" kg" class="w-full" />
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-1">Bíceps (cm)</label>
                            <InputNumber v-model="measurementForm.biceps" :min="0" :step="0.1" :minFractionDigits="1" suffix=" cm" class="w-full" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Antebrazo (cm)</label>
                            <InputNumber v-model="measurementForm.forearm" :min="0" :step="0.1" :minFractionDigits="1" suffix=" cm" class="w-full" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Pecho (cm)</label>
                            <InputNumber v-model="measurementForm.chest" :min="0" :step="0.1" :minFractionDigits="1" suffix=" cm" class="w-full" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Cintura (cm)</label>
                            <InputNumber v-model="measurementForm.waist" :min="0" :step="0.1" :minFractionDigits="1" suffix=" cm" class="w-full" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Muslo (cm)</label>
                            <InputNumber v-model="measurementForm.thigh" :min="0" :step="0.1" :minFractionDigits="1" suffix=" cm" class="w-full" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Pantorrilla (cm)</label>
                            <InputNumber v-model="measurementForm.calf" :min="0" :step="0.1" :minFractionDigits="1" suffix=" cm" class="w-full" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Notas (opcional)</label>
                        <Textarea v-model="measurementForm.notes" rows="3" class="w-full" />
                    </div>
                </div>
                <template #footer>
                    <Button label="Cancelar" @click="showMeasurementDialog = false" severity="secondary" />
                    <Button :label="editingMeasurement ? 'Actualizar' : 'Guardar'" @click="saveMeasurement" severity="success" />
                </template>
            </Dialog>

            <!-- Save Diet Plan Dialog -->
            <Dialog v-model:visible="showSaveDietPlanDialog" header="Guardar Planificación" :modal="true" class="w-full md:w-1/2">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Nombre de la Planificación *</label>
                        <InputText v-model="saveDietPlanForm.name" placeholder="Ej: Dieta de volumen" class="w-full" />
                    </div>

                    <Divider />

                    <div>
                        <h4 class="text-sm font-semibold mb-3 text-gray-700 dark:text-gray-300">Totales de esta planificación</h4>
                        <div class="grid grid-cols-2 gap-3 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-600 dark:text-gray-400">Calorías</span>
                                <span class="font-semibold text-indigo-600">{{ Math.round(dietTotals.calories) }} kcal</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600 dark:text-gray-400">Proteína</span>
                                <span class="font-semibold text-red-600">{{ Math.round(dietTotals.protein) }}g</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600 dark:text-gray-400">Carbohidratos</span>
                                <span class="font-semibold text-orange-600">{{ Math.round(dietTotals.carbs) }}g</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600 dark:text-gray-400">Grasas</span>
                                <span class="font-semibold text-yellow-600">{{ Math.round(dietTotals.fat) }}g</span>
                            </div>
                        </div>
                    </div>
                </div>
                <template #footer>
                    <Button label="Cancelar" @click="showSaveDietPlanDialog = false" severity="secondary" />
                    <Button label="Guardar" @click="saveDietPlan" severity="success" :loading="savingDietPlan" :disabled="!saveDietPlanForm.name" />
                </template>
            </Dialog>

            <!-- Delete Confirmations -->
            <Dialog v-model:visible="showDeleteDietPlanDialog" header="Confirmar Eliminación" :modal="true">
                <p>¿Estás seguro de eliminar esta planificación?</p>
                <template #footer>
                    <Button label="Cancelar" @click="showDeleteDietPlanDialog = false" severity="secondary" />
                    <Button label="Eliminar" @click="deleteDietPlan" severity="danger" />
                </template>
            </Dialog>

            <Dialog v-model:visible="showDeleteFoodItemDialog" header="Confirmar Eliminación" :modal="true">
                <p>¿Estás seguro de eliminar este alimento? También se eliminarán todos sus registros.</p>
                <template #footer>
                    <Button label="Cancelar" @click="showDeleteFoodItemDialog = false" severity="secondary" />
                    <Button label="Eliminar" @click="deleteFoodItem" severity="danger" />
                </template>
            </Dialog>

            <Dialog v-model:visible="showDeleteFoodDialog" header="Confirmar Eliminación" :modal="true">
                <p>¿Estás seguro de eliminar este alimento? También se eliminarán todos sus registros.</p>
                <template #footer>
                    <Button label="Cancelar" @click="showDeleteFoodDialog = false" severity="secondary" />
                    <Button label="Eliminar" @click="deleteFood" severity="danger" />
                </template>
            </Dialog>

            <Dialog v-model:visible="showDeleteEntryDialog" header="Confirmar Eliminación" :modal="true">
                <p>¿Estás seguro de eliminar este registro?</p>
                <template #footer>
                    <Button label="Cancelar" @click="showDeleteEntryDialog = false" severity="secondary" />
                    <Button label="Eliminar" @click="deleteEntry" severity="danger" />
                </template>
            </Dialog>

            <Dialog v-model:visible="showDeletePlanDialog" header="Confirmar Eliminación" :modal="true">
                <p>¿Estás seguro de eliminar este plan alimentario?</p>
                <template #footer>
                    <Button label="Cancelar" @click="showDeletePlanDialog = false" severity="secondary" />
                    <Button label="Eliminar" @click="deletePlan" severity="danger" />
                </template>
            </Dialog>

            <Dialog v-model:visible="showDeleteMeasurementDialog" header="Confirmar Eliminación" :modal="true">
                <p>¿Estás seguro de eliminar esta medición?</p>
                <template #footer>
                    <Button label="Cancelar" @click="showDeleteMeasurementDialog = false" severity="secondary" />
                    <Button label="Eliminar" @click="deleteMeasurement" severity="danger" />
                </template>
            </Dialog>

            <!-- Toast for notifications -->
            <Toast />
        </div>
    </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { router } from '@inertiajs/vue3';
import Toast from 'primevue/toast';
import { useToast } from 'primevue/usetoast';
import AppLayout from '@/Layouts/AppLayout.vue';
import Card from 'primevue/card';
import Calendar from 'primevue/calendar';
import Tag from 'primevue/tag';
import ProgressBar from 'primevue/progressbar';
import TabView from 'primevue/tabview';
import TabPanel from 'primevue/tabpanel';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import InputText from 'primevue/inputtext';
import InputNumber from 'primevue/inputnumber';
import Dropdown from 'primevue/dropdown';
import SelectButton from 'primevue/selectbutton';
import Message from 'primevue/message';
import Divider from 'primevue/divider';
import Textarea from 'primevue/textarea';
import Slider from 'primevue/slider';
import RadioButton from 'primevue/radiobutton';
import axios from 'axios';

const toast = useToast();

const props = defineProps({
    calorieGoal: Object,
    foods: Array,
    dailyEntries: Array,
    selectedDate: String,
    totals: Object,
    difference: Number,
});

// Date selection
const selectedDateObj = ref(new Date(props.selectedDate));

const onDateChange = () => {
    const year = selectedDateObj.value.getFullYear();
    const month = String(selectedDateObj.value.getMonth() + 1).padStart(2, '0');
    const day = String(selectedDateObj.value.getDate()).padStart(2, '0');
    const dateString = `${year}-${month}-${day}`;

    router.get('/calories', { date: dateString }, { preserveState: true });
};

// Meal types
const mealTypes = [
    { label: 'Desayuno', value: 'desayuno', icon: 'pi pi-sun' },
    { label: 'Comida', value: 'comida', icon: 'pi pi-clock' },
    { label: 'Cena', value: 'cena', icon: 'pi pi-moon' },
    { label: 'Snack', value: 'snack', icon: 'pi pi-apple' },
];

// Gender options
const genderOptions = [
    { label: 'Hombre', value: 'male' },
    { label: 'Mujer', value: 'female' },
    { label: 'Otro', value: 'other' },
];

// Weekly training sessions options
const weeklyTrainingSessionsOptions = [
    { label: '0 sesiones', value: '0' },
    { label: '1-3 sesiones', value: '1-3' },
    { label: '4-6 sesiones', value: '4-6' },
    { label: '7+ sesiones', value: '7+' },
];

// Daily steps level options
const dailyStepsOptions = [
    { label: 'Sedentario', value: 'sedentary', description: 'Menos de 5000 pasos al día' },
    { label: 'Moderadamente Activo', value: 'moderate', description: 'Entre 5000 y 15000 pasos al día' },
    { label: 'Muy Activo', value: 'very_active', description: 'Normalmente más de 15000 pasos al día' },
];

// Experience levels
const experienceLevelOptions = [
    { label: 'Ninguno', value: 'none' },
    { label: 'Principiante', value: 'beginner' },
    { label: 'Intermedio', value: 'intermediate' },
    { label: 'Avanzado', value: 'advanced' },
];

// Athletic level options
const athleticLevelOptions = [
    { label: 'Me ejercito regularmente', value: 'recreational' },
    { label: 'Soy un atleta', value: 'athlete' },
    { label: 'Soy un atleta profesional', value: 'professional' },
];

// Recent weight trend options
const recentWeightTrendOptions = [
    { label: 'Bajando', value: 'losing' },
    { label: 'Manteniendo', value: 'maintaining' },
    { label: 'Subiendo', value: 'gaining' },
    { label: 'No sé', value: 'unknown' },
];

// Training type options
const trainingTypeOptions = [
    { label: 'Ninguno', value: 'none' },
    { label: 'Pesas', value: 'weights' },
    { label: 'Cardio', value: 'cardio' },
    { label: 'Pesas y Cardio', value: 'both' },
];

// Diet type options
const dietTypeOptions = [
    { label: 'Balanceado', value: 'balanced', description: '30% grasas, distribución equilibrada' },
    { label: 'Bajo en Grasas', value: 'low_fat', description: '20% grasas, alto en carbohidratos' },
    { label: 'Bajo en Carbos', value: 'low_carb', description: '35% grasas, reducción de carbos' },
    { label: 'Cetogénica (Keto)', value: 'keto', description: '70% grasas, muy bajo en carbos' },
];

// Protein preference options
const proteinPreferenceOptions = [
    { label: 'Baja', value: 'low' },
    { label: 'Moderada', value: 'moderate' },
    { label: 'Alta', value: 'high' },
    { label: 'Extra Alta', value: 'extra_high' },
];

// Objective options
const objectiveOptions = [
    { label: 'Mantener', value: 'maintain' },
    { label: 'Perder Peso', value: 'lose' },
    { label: 'Ganar Peso', value: 'gain' },
];


// Dialogs
const showAddFoodDialog = ref(false);
const showAddEntryDialog = ref(false);
const showGoalDialog = ref(false);
const showDeleteFoodDialog = ref(false);
const showDeleteEntryDialog = ref(false);
const showDeletePlanDialog = ref(false);
const showMeasurementDialog = ref(false);
const showDeleteMeasurementDialog = ref(false);
const showFoodDialog = ref(false);
const showDeleteFoodItemDialog = ref(false);

// Forms
const foodForm = ref({
    name: '',
    brand: '',
    serving_size: 100,
    calories: 0,
    protein: 0,
    carbs: 0,
    fat: 0,
});

const foodItemForm = ref({
    name: '',
    brand: '',
    serving_size: 100,
    calories: 0,
    protein: 0,
    carbs: 0,
    fat: 0,
});

const entryForm = ref({
    food_id: null,
    date: props.selectedDate,
    quantity: 100,
    meal_type: 'comida',
});

const goalForm = ref({
    current_weight: null,
    target_weight: null,
    height: null,
    age: null,
    gender: 'male',
    body_fat_percentage: null,
    has_weighed_over_81kg: false,
    recent_weight_trend: 'unknown',
    weekly_training_sessions: '0',
    daily_steps_level: 'moderate',
    training_type: 'none',
    weight_training_experience: 'none',
    cardio_experience: 'none',
    athletic_level: 'recreational',
    diet_type: 'balanced',
    protein_preference: 'moderate',
    objective: 'maintain',
    progress_rate_kg: null,
});

const calculatedResults = ref({
    bmr: 0,
    tdee: 0,
    metabolic_adaptation_factor: 1.0,
    neat_calories: 0,
    tea_calories: 0,
    deficit_surplus: 0,
    daily_calorie_goal: 0,
    protein_goal: 0,
    carbs_goal: 0,
    fat_goal: 0,
});

const measurementForm = ref({
    measurement_date: new Date(),
    weight: null,
    biceps: null,
    forearm: null,
    chest: null,
    waist: null,
    thigh: null,
    calf: null,
    notes: '',
});

// Editing states
const editingFood = ref(null);
const editingEntry = ref(null);
const editingGoal = ref(null);
const editingMeasurement = ref(null);
const editingFoodItem = ref(null);
const foodToDelete = ref(null);
const entryToDelete = ref(null);
const measurementToDelete = ref(null);
const foodItemToDelete = ref(null);

// Meal Plans
const mealPlans = ref([]);
const mealPlanDate = ref(new Date());
const generatingPlan = ref(false);
const planToDelete = ref(null);

// Body Measurements
const bodyMeasurements = ref([]);

// Foods List (reactive copy of props.foods for CRUD operations)
const foodsList = ref([...props.foods]);

// Diet Planner
const dietItems = ref([]);
const optimizingDiet = ref(false);

// Diet Plan Save/Load
const savedDietPlans = ref([]);
const showSaveDietPlanDialog = ref(false);
const saveDietPlanForm = ref({ name: '' });
const showDeleteDietPlanDialog = ref(false);
const dietPlanToDelete = ref(null);
const savingDietPlan = ref(false);
const loadingDietPlans = ref(false);

// Computed
const calorieProgress = computed(() => {
    if (!props.calorieGoal) return 0;
    return Math.min(100, (props.totals.calories / props.calorieGoal.daily_calorie_goal) * 100);
});

const differenceLabel = computed(() => {
    if (props.difference === null) return '';
    const abs = Math.abs(Math.round(props.difference));
    if (props.difference > 0) return `+${abs} kcal`;
    return `-${abs} kcal`;
});

const differenceSeverity = computed(() => {
    if (props.difference === null) return 'info';
    if (Math.abs(props.difference) < 100) return 'success';
    if (props.difference > 0) return 'warn';
    return 'info';
});

const proteinPercentage = computed(() => {
    if (calculatedResults.value.daily_calorie_goal === 0) return 0;
    return Math.round((calculatedResults.value.protein_goal * 4 / calculatedResults.value.daily_calorie_goal) * 100);
});

const carbsPercentage = computed(() => {
    if (calculatedResults.value.daily_calorie_goal === 0) return 0;
    return Math.round((calculatedResults.value.carbs_goal * 4 / calculatedResults.value.daily_calorie_goal) * 100);
});

const fatPercentage = computed(() => {
    if (calculatedResults.value.daily_calorie_goal === 0) return 0;
    return Math.round((calculatedResults.value.fat_goal * 9 / calculatedResults.value.daily_calorie_goal) * 100);
});

// Diet Planner Computed Properties
const dietTotals = computed(() => {
    return dietItems.value.reduce((totals, item) => {
        if (item.quantity > 0) {
            const multiplier = item.quantity / item.food.serving_size;
            totals.calories += item.food.calories * multiplier;
            totals.protein += item.food.protein * multiplier;
            totals.carbs += item.food.carbs * multiplier;
            totals.fat += item.food.fat * multiplier;
        }
        return totals;
    }, { calories: 0, protein: 0, carbs: 0, fat: 0 });
});

const dietCalorieProgress = computed(() => {
    if (!props.calorieGoal) return 0;
    return Math.min(100, (dietTotals.value.calories / props.calorieGoal.daily_calorie_goal) * 100);
});

const dietProteinProgress = computed(() => {
    if (!props.calorieGoal) return 0;
    return Math.min(100, (dietTotals.value.protein / props.calorieGoal.protein_goal) * 100);
});

const dietCarbsProgress = computed(() => {
    if (!props.calorieGoal) return 0;
    return Math.min(100, (dietTotals.value.carbs / props.calorieGoal.carbs_goal) * 100);
});

const dietFatProgress = computed(() => {
    if (!props.calorieGoal) return 0;
    return Math.min(100, (dietTotals.value.fat / props.calorieGoal.fat_goal) * 100);
});

const sortedDietItems = computed(() => {
    return [...dietItems.value].sort((a, b) => {
        // Favorites first
        if (a.food.is_favorite && !b.food.is_favorite) return -1;
        if (!a.food.is_favorite && b.food.is_favorite) return 1;
        // Then alphabetically
        return a.food.name.localeCompare(b.food.name);
    });
});

const hasItemsWithQuantity = computed(() => {
    return dietItems.value.some(item => item.quantity > 0);
});

// Methods
const entriesByMealType = (mealType) => {
    return props.dailyEntries.filter(entry => entry.meal_type === mealType);
};

const calculateMacros = (entry) => {
    const multiplier = entry.quantity / entry.food.serving_size;
    return {
        calories: Math.round(entry.food.calories * multiplier),
        protein: Math.round(entry.food.protein * multiplier * 10) / 10,
        carbs: Math.round(entry.food.carbs * multiplier * 10) / 10,
        fat: Math.round(entry.food.fat * multiplier * 10) / 10,
    };
};

// Diet Planner Methods
const initializeDietItems = () => {
    dietItems.value = foodsList.value.map(food => ({
        food_id: food.id,
        food: food,
        quantity: 0
    }));
};

const updateDietItem = (index, newQuantity) => {
    dietItems.value[index].quantity = newQuantity;
};

const calculateItemMacros = (food, quantity) => {
    if (quantity === 0) return null;
    const multiplier = quantity / food.serving_size;
    return {
        calories: Math.round(food.calories * multiplier),
        protein: Math.round(food.protein * multiplier * 10) / 10,
        carbs: Math.round(food.carbs * multiplier * 10) / 10,
        fat: Math.round(food.fat * multiplier * 10) / 10,
    };
};

const clearAllQuantities = () => {
    dietItems.value.forEach(item => {
        item.quantity = 0;
    });
};

const optimizeDietWithAI = async () => {
    if (!props.calorieGoal) return;

    optimizingDiet.value = true;

    try {
        // Prepare payload with foods and their current quantities
        const payload = {
            foods: dietItems.value.map(item => ({
                id: item.food.id,
                name: item.food.name,
                serving_size: item.food.serving_size,
                calories: item.food.calories,
                protein: item.food.protein,
                carbs: item.food.carbs,
                fat: item.food.fat,
                current_quantity: item.quantity,
            })),
            goal: {
                calories: props.calorieGoal.daily_calorie_goal,
                protein: props.calorieGoal.protein_goal,
                carbs: props.calorieGoal.carbs_goal,
                fat: props.calorieGoal.fat_goal,
            },
        };

        // Make POST request to optimize endpoint
        const response = await axios.post('/calories/optimize-diet', payload);

        if (response.data.success) {
            // Update all slider quantities with optimized values
            const optimizedQuantities = response.data.optimized_quantities;

            dietItems.value.forEach(item => {
                const foodId = item.food.id;
                if (optimizedQuantities.hasOwnProperty(foodId)) {
                    item.quantity = optimizedQuantities[foodId];
                }
            });

            // Show success toast with AI explanation
            toast.add({
                severity: 'success',
                summary: 'Dieta Optimizada',
                detail: response.data.explanation,
                life: 8000,
            });
        }
    } catch (error) {
        console.error('Error optimizing diet:', error);
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: error.response?.data?.message || 'Error al optimizar la dieta con IA',
            life: 5000,
        });
    } finally {
        optimizingDiet.value = false;
    }
};

const getProgressSeverity = (progress) => {
    if (progress < 80) return 'warn'; // Under goal
    if (progress <= 105) return 'success'; // Close to goal
    return 'danger'; // Over goal
};

const goalTypeLabel = (type) => {
    const labels = {
        deficit: 'Déficit',
        maintenance: 'Mantenimiento',
        surplus: 'Superávit',
    };
    return labels[type] || type;
};

const goalTypeSeverity = (type) => {
    const severities = {
        deficit: 'info',
        maintenance: 'success',
        surplus: 'warn',
    };
    return severities[type] || 'info';
};

const objectiveLabel = (objective) => {
    const labels = {
        maintain: 'Mantener',
        lose: 'Perder Peso',
        gain: 'Ganar Peso',
    };
    return labels[objective] || objective;
};

const objectiveSeverity = (objective) => {
    const severities = {
        maintain: 'success',
        lose: 'info',
        gain: 'warn',
    };
    return severities[objective] || 'info';
};

// Food CRUD
const saveFood = () => {
    if (editingFood.value) {
        router.put(`/calories/foods/${editingFood.value.id}`, foodForm.value);
    } else {
        router.post('/calories/foods', foodForm.value);
    }
    showAddFoodDialog.value = false;
    resetFoodForm();
};

const editFood = (food) => {
    editingFood.value = food;
    foodForm.value = { ...food };
    showAddFoodDialog.value = true;
};

const confirmDeleteFood = (food) => {
    foodToDelete.value = food;
    showDeleteFoodDialog.value = true;
};

const deleteFood = () => {
    router.delete(`/calories/foods/${foodToDelete.value.id}`);
    showDeleteFoodDialog.value = false;
    foodToDelete.value = null;
};

const toggleFavorite = (food) => {
    router.post(`/calories/foods/${food.id}/favorite`);
};

const resetFoodForm = () => {
    foodForm.value = {
        name: '',
        brand: '',
        serving_size: 100,
        calories: 0,
        protein: 0,
        carbs: 0,
        fat: 0,
    };
    editingFood.value = null;
};

// Food Database CRUD
const getFoods = async () => {
    try {
        const response = await axios.get('/calories/foods');
        foodsList.value = response.data;
    } catch (error) {
        console.error('Error loading foods:', error);
    }
};

const saveFoodItem = async () => {
    if (!foodItemForm.value.name || !foodItemForm.value.serving_size || foodItemForm.value.calories === null) {
        alert('Por favor completa todos los campos requeridos');
        return;
    }

    try {
        if (editingFoodItem.value) {
            await axios.put(`/calories/foods/${editingFoodItem.value.id}`, foodItemForm.value);
        } else {
            await axios.post('/calories/foods', foodItemForm.value);
        }

        showFoodDialog.value = false;
        resetFoodItemForm();
        getFoods();
    } catch (error) {
        console.error('Error saving food:', error);
        alert('Error al guardar el alimento');
    }
};

const editFoodItem = (food) => {
    editingFoodItem.value = food;
    foodItemForm.value = { ...food };
    showFoodDialog.value = true;
};

const confirmDeleteFoodItem = (food) => {
    foodItemToDelete.value = food;
    showDeleteFoodItemDialog.value = true;
};

const deleteFoodItem = async () => {
    if (!foodItemToDelete.value) return;

    try {
        await axios.delete(`/calories/foods/${foodItemToDelete.value.id}`);
        showDeleteFoodItemDialog.value = false;
        foodItemToDelete.value = null;
        getFoods();
    } catch (error) {
        console.error('Error deleting food:', error);
        alert('Error al eliminar el alimento');
    }
};

const toggleFavoriteFood = async (food) => {
    try {
        await axios.post(`/calories/foods/${food.id}/favorite`);
        getFoods();
    } catch (error) {
        console.error('Error toggling favorite:', error);
        alert('Error al marcar/desmarcar favorito');
    }
};

const resetFoodItemForm = () => {
    foodItemForm.value = {
        name: '',
        brand: '',
        serving_size: 100,
        calories: 0,
        protein: 0,
        carbs: 0,
        fat: 0,
    };
    editingFoodItem.value = null;
};

// Entry CRUD
const saveEntry = () => {
    entryForm.value.date = props.selectedDate;

    if (editingEntry.value) {
        router.put(`/calories/entries/${editingEntry.value.id}`, entryForm.value);
    } else {
        router.post('/calories/entries', entryForm.value);
    }
    showAddEntryDialog.value = false;
    resetEntryForm();
};

const editEntry = (entry) => {
    editingEntry.value = entry;
    entryForm.value = {
        food_id: entry.food_id,
        date: entry.date,
        quantity: entry.quantity,
        meal_type: entry.meal_type,
    };
    showAddEntryDialog.value = true;
};

const confirmDeleteEntry = (entry) => {
    entryToDelete.value = entry;
    showDeleteEntryDialog.value = true;
};

const deleteEntry = () => {
    router.delete(`/calories/entries/${entryToDelete.value.id}`);
    showDeleteEntryDialog.value = false;
    entryToDelete.value = null;
};

const resetEntryForm = () => {
    entryForm.value = {
        food_id: null,
        date: props.selectedDate,
        quantity: 100,
        meal_type: 'comida',
    };
    editingEntry.value = null;
};

// Goal CRUD
const saveGoal = () => {
    // Validar campos requeridos
    if (!goalForm.value.current_weight || goalForm.value.current_weight <= 0) {
        alert('Por favor ingresa tu peso actual');
        return;
    }
    if (!goalForm.value.height || goalForm.value.height <= 0) {
        alert('Por favor ingresa tu altura');
        return;
    }
    if (!goalForm.value.age || goalForm.value.age <= 0) {
        alert('Por favor ingresa tu edad');
        return;
    }

    // Solo enviar los campos del formulario, el backend calculará el resto
    const payload = { ...goalForm.value };

    console.log('Saving goal with payload:', payload);

    if (editingGoal.value) {
        router.put(`/calories/goals/${editingGoal.value.id}`, payload, {
            onSuccess: () => {
                showGoalDialog.value = false;
                resetGoalForm();
            },
            onError: (errors) => {
                console.error('Error updating goal:', errors);
            }
        });
    } else {
        router.post('/calories/goals', payload, {
            onSuccess: () => {
                showGoalDialog.value = false;
                resetGoalForm();
            },
            onError: (errors) => {
                console.error('Error creating goal:', errors);
            }
        });
    }
};

const editGoal = (goal) => {
    editingGoal.value = goal;
    goalForm.value = {
        current_weight: goal.current_weight,
        target_weight: goal.target_weight,
        height: goal.height,
        age: goal.age,
        gender: goal.gender,
        body_fat_percentage: goal.body_fat_percentage,
        has_weighed_over_81kg: goal.has_weighed_over_81kg || false,
        recent_weight_trend: goal.recent_weight_trend || 'unknown',
        weekly_training_sessions: goal.weekly_training_sessions || '0',
        daily_steps_level: goal.daily_steps_level || 'moderate',
        training_type: goal.training_type,
        weight_training_experience: goal.weight_training_experience || 'none',
        cardio_experience: goal.cardio_experience || 'none',
        athletic_level: goal.athletic_level || 'recreational',
        diet_type: goal.diet_type,
        protein_preference: goal.protein_preference,
        objective: goal.objective,
        progress_rate_kg: goal.progress_rate_kg,
    };
    showGoalDialog.value = true;
    calculateAllMetrics();
};

const resetGoalForm = () => {
    goalForm.value = {
        current_weight: null,
        target_weight: null,
        height: null,
        age: null,
        gender: 'male',
        body_fat_percentage: null,
        has_weighed_over_81kg: false,
        recent_weight_trend: 'unknown',
        weekly_training_sessions: '0',
        daily_steps_level: 'moderate',
        training_type: 'none',
        weight_training_experience: 'none',
        cardio_experience: 'none',
        athletic_level: 'recreational',
        diet_type: 'balanced',
        protein_preference: 'moderate',
        objective: 'maintain',
        progress_rate_kg: null,
    };
    calculatedResults.value = {
        bmr: 0,
        tdee: 0,
        metabolic_adaptation_factor: 1.0,
        neat_calories: 0,
        tea_calories: 0,
        deficit_surplus: 0,
        daily_calorie_goal: 0,
        protein_goal: 0,
        carbs_goal: 0,
        fat_goal: 0,
    };
    editingGoal.value = null;
};

// All metrics calculation using backend formulas with advanced precision
const calculateAllMetrics = () => {
    const {
        current_weight, height, age, gender, body_fat_percentage,
        has_weighed_over_81kg, recent_weight_trend,
        weekly_training_sessions, daily_steps_level, training_type,
        weight_training_experience, cardio_experience, athletic_level,
        diet_type, protein_preference, objective, progress_rate_kg
    } = goalForm.value;

    if (!current_weight || !height || !age) {
        calculatedResults.value = {
            bmr: 0,
            tdee: 0,
            metabolic_adaptation_factor: 1.0,
            neat_calories: 0,
            tea_calories: 0,
            deficit_surplus: 0,
            daily_calorie_goal: 0,
            protein_goal: 0,
            carbs_goal: 0,
            fat_goal: 0,
        };
        return;
    }

    // 1. Calculate BMR
    let bmr = 0;
    if (body_fat_percentage && body_fat_percentage > 0) {
        // Katch-McArdle
        const leanBodyMass = current_weight * (1 - body_fat_percentage / 100);
        bmr = 370 + (21.6 * leanBodyMass);
    } else {
        // Mifflin-St Jeor
        bmr = (10 * current_weight) + (6.25 * height) - (5 * age);
        if (gender === 'male') {
            bmr += 5;
        } else if (gender === 'female') {
            bmr -= 161;
        }
    }

    // 2. Calculate NEAT (Non-Exercise Activity Thermogenesis)
    const neatMultipliers = {
        sedentary: 0.15,
        moderate: 0.25,
        very_active: 0.40,
    };
    const baseNeat = bmr * (neatMultipliers[daily_steps_level] || 0.25);
    const weightFactor = 1 + ((current_weight - 70) * 0.003);
    const neatCalories = baseNeat * weightFactor;

    // 3. Calculate TEA (Thermic Effect of Activity - exercise)
    const caloriesPerSession = {
        none: 0,
        weights: 250,
        cardio: 350,
        both: 300,
    };
    const baseCals = caloriesPerSession[training_type] || 0;
    const teaWeightFactor = current_weight / 70;

    const sessionsMultiplier = {
        '0': 0,
        '1-3': 2,
        '4-6': 5,
        '7+': 7,
    };
    const sessions = sessionsMultiplier[weekly_training_sessions] || 0;

    let experienceFactor = 1.0;
    if (training_type === 'weights' || training_type === 'both') {
        const weightExpFactors = {
            none: 1.0,
            beginner: 1.15,
            intermediate: 1.0,
            advanced: 0.95,
        };
        experienceFactor *= weightExpFactors[weight_training_experience] || 1.0;
    }
    if (training_type === 'cardio' || training_type === 'both') {
        const cardioExpFactors = {
            none: 1.0,
            beginner: 1.10,
            intermediate: 1.0,
            advanced: 0.90,
        };
        experienceFactor *= cardioExpFactors[cardio_experience] || 1.0;
    }

    const athleticFactors = {
        recreational: 1.0,
        athlete: 1.10,
        professional: 1.15,
    };
    const athleticFactor = athleticFactors[athletic_level] || 1.0;

    const weeklyTEA = baseCals * teaWeightFactor * sessions * experienceFactor * athleticFactor;
    const teaCalories = weeklyTEA / 7;

    // 4. Calculate metabolic adaptation factor
    let adaptationFactor = 1.0;
    if (has_weighed_over_81kg) {
        adaptationFactor *= 0.97;
    }
    if (recent_weight_trend === 'losing' && objective === 'lose') {
        adaptationFactor *= 0.95;
    } else if (recent_weight_trend === 'gaining' && objective === 'lose') {
        adaptationFactor *= 1.02;
    } else if (recent_weight_trend === 'losing' && objective === 'gain') {
        adaptationFactor *= 1.03;
    }

    // 5. Calculate TDEE (BMR + NEAT + TEA + TEF)
    const tef = (bmr + neatCalories + teaCalories) * 0.10;
    const rawTDEE = bmr + neatCalories + teaCalories + tef;
    const tdee = rawTDEE * adaptationFactor;

    // 6. Calculate deficit/surplus
    let deficitSurplus = 0;
    if (objective === 'lose' || objective === 'gain') {
        const kgPerWeek = progress_rate_kg || 0;
        const dailyChange = (kgPerWeek * 7700) / 7;
        deficitSurplus = objective === 'lose' ? -dailyChange : dailyChange;
    }

    // 7. Calculate target calories
    let targetCalories = tdee + deficitSurplus;
    const minCalories = 1382;
    if (targetCalories < minCalories) {
        targetCalories = minCalories;
    }

    // 8. Calculate macros
    const proteinMultipliers = {
        low: 1.6,
        moderate: 2.0,
        high: 2.4,
        extra_high: 2.7,
    };
    const protein = current_weight * (proteinMultipliers[protein_preference] || 2.0);

    const fatPercentages = {
        balanced: 0.30,
        low_fat: 0.20,
        low_carb: 0.35,
        keto: 0.70,
    };
    const fatPercentage = fatPercentages[diet_type] || 0.30;
    const fat = (targetCalories * fatPercentage) / 9;

    const proteinCalories = protein * 4;
    const fatCalories = fat * 9;
    const carbCalories = targetCalories - proteinCalories - fatCalories;
    const carbs = Math.max(0, carbCalories / 4);

    calculatedResults.value = {
        bmr: Math.round(bmr),
        tdee: Math.round(tdee),
        metabolic_adaptation_factor: parseFloat(adaptationFactor.toFixed(3)),
        neat_calories: Math.round(neatCalories),
        tea_calories: Math.round(teaCalories),
        deficit_surplus: Math.round(deficitSurplus),
        daily_calorie_goal: Math.round(targetCalories),
        protein_goal: Math.round(protein),
        fat_goal: Math.round(fat),
        carbs_goal: Math.round(carbs),
    };
};

// Meal Plan methods
const loadMealPlans = async () => {
    try {
        const response = await axios.get(route('calories.getMealPlans'));
        mealPlans.value = response.data;
    } catch (error) {
        console.error('Error loading meal plans:', error);
    }
};

const generateMealPlan = async () => {
    if (!props.calorieGoal) {
        alert('Necesitas crear una meta calórica primero');
        return;
    }

    generatingPlan.value = true;

    const year = mealPlanDate.value.getFullYear();
    const month = String(mealPlanDate.value.getMonth() + 1).padStart(2, '0');
    const day = String(mealPlanDate.value.getDate()).padStart(2, '0');
    const dateString = `${year}-${month}-${day}`;

    router.post(route('calories.generateMealPlan'), {
        calorie_goal_id: props.calorieGoal.id,
        plan_date: dateString,
    }, {
        onSuccess: () => {
            generatingPlan.value = false;
            loadMealPlans();
        },
        onError: (errors) => {
            generatingPlan.value = false;
            console.error('Error generating meal plan:', errors);
            alert('Error al generar el plan: ' + (errors.error || 'Error desconocido'));
        }
    });
};

const getMealsForType = (plan, mealType) => {
    if (!plan.meals_detailed) return [];
    return plan.meals_detailed.filter(meal => meal.meal_type === mealType);
};

const calculateMealMacros = (meal) => {
    if (!meal.food) return { calories: 0, protein: 0, carbs: 0, fat: 0 };
    const multiplier = meal.quantity / meal.food.serving_size;
    return {
        calories: Math.round(meal.food.calories * multiplier),
        protein: Math.round(meal.food.protein * multiplier * 10) / 10,
        carbs: Math.round(meal.food.carbs * multiplier * 10) / 10,
        fat: Math.round(meal.food.fat * multiplier * 10) / 10,
    };
};

const calculatePlanTotals = (plan) => {
    if (!plan.meals_detailed) return { calories: 0, protein: 0, carbs: 0, fat: 0 };

    return plan.meals_detailed.reduce((totals, meal) => {
        const macros = calculateMealMacros(meal);
        return {
            calories: totals.calories + macros.calories,
            protein: totals.protein + macros.protein,
            carbs: totals.carbs + macros.carbs,
            fat: totals.fat + macros.fat,
        };
    }, { calories: 0, protein: 0, carbs: 0, fat: 0 });
};

const calculateMealTypeTotals = (plan, mealType) => {
    const meals = getMealsForType(plan, mealType);
    return meals.reduce((totals, meal) => {
        const macros = calculateMealMacros(meal);
        return {
            calories: totals.calories + macros.calories,
            protein: totals.protein + macros.protein,
            carbs: totals.carbs + macros.carbs,
            fat: totals.fat + macros.fat,
        };
    }, { calories: 0, protein: 0, carbs: 0, fat: 0 });
};

const adjustMealQuantity = (plan, meal, adjustment) => {
    const newQuantity = meal.quantity + adjustment;
    if (newQuantity >= 1) {
        meal.quantity = newQuantity;
        updatePlanTotals(plan);
    }
};

const updatePlanTotals = (plan) => {
    // Force reactivity update
    const totals = calculatePlanTotals(plan);
    plan.total_calories = totals.calories;
    plan.total_protein = totals.protein;
    plan.total_carbs = totals.carbs;
    plan.total_fat = totals.fat;
};

const formatDate = (dateString) => {
    const date = new Date(dateString);
    return date.toLocaleDateString('es-MX', { year: 'numeric', month: 'long', day: 'numeric' });
};

const formatGoalDate = (dateString) => {
    const date = new Date(dateString);
    return date.toLocaleDateString('es-MX', { year: 'numeric', month: 'short', day: 'numeric' });
};

const applyPlanToDay = (plan) => {
    if (!confirm('¿Deseas aplicar este plan al día actual? Esto agregará todas las comidas a tu registro del día de hoy.')) {
        return;
    }

    const today = new Date().toISOString().split('T')[0];

    plan.meals_detailed.forEach(meal => {
        router.post(route('calories.storeDailyEntry'), {
            food_id: meal.food.id,
            date: today,
            quantity: meal.quantity,
            meal_type: meal.meal_type,
        }, {
            preserveScroll: true,
            preserveState: true,
        });
    });

    setTimeout(() => {
        router.visit(route('calories.index'), { preserveState: false });
    }, 1000);
};

const confirmDeletePlan = (plan) => {
    planToDelete.value = plan;
    showDeletePlanDialog.value = true;
};

const deletePlan = async () => {
    if (!planToDelete.value) return;

    try {
        await axios.delete(`/calories/meal-plans/${planToDelete.value.id}`);
        mealPlans.value = mealPlans.value.filter(p => p.id !== planToDelete.value.id);
        showDeletePlanDialog.value = false;
        planToDelete.value = null;
    } catch (error) {
        console.error('Error deleting meal plan:', error);
        alert('Error al eliminar el plan');
    }
};

// Body Measurements CRUD
const getMeasurements = async () => {
    try {
        const response = await axios.get('/body-measurements');
        bodyMeasurements.value = response.data;
    } catch (error) {
        console.error('Error loading measurements:', error);
    }
};

const saveMeasurement = async () => {
    if (!measurementForm.value.weight || measurementForm.value.weight <= 0) {
        alert('Por favor ingresa el peso');
        return;
    }

    try {
        // Format date to YYYY-MM-DD
        const date = measurementForm.value.measurement_date;
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        const dateString = `${year}-${month}-${day}`;

        const payload = {
            ...measurementForm.value,
            measurement_date: dateString,
        };

        if (editingMeasurement.value) {
            await axios.put(`/body-measurements/${editingMeasurement.value.id}`, payload);
        } else {
            await axios.post('/body-measurements', payload);
        }

        showMeasurementDialog.value = false;
        resetMeasurementForm();
        getMeasurements();
    } catch (error) {
        console.error('Error saving measurement:', error);
        alert('Error al guardar la medición');
    }
};

const editMeasurement = (measurement) => {
    editingMeasurement.value = measurement;
    measurementForm.value = {
        measurement_date: new Date(measurement.measurement_date),
        weight: measurement.weight,
        biceps: measurement.biceps,
        forearm: measurement.forearm,
        chest: measurement.chest,
        waist: measurement.waist,
        thigh: measurement.thigh,
        calf: measurement.calf,
        notes: measurement.notes || '',
    };
    showMeasurementDialog.value = true;
};

const confirmDeleteMeasurement = (measurement) => {
    measurementToDelete.value = measurement;
    showDeleteMeasurementDialog.value = true;
};

const deleteMeasurement = async () => {
    if (!measurementToDelete.value) return;

    try {
        await axios.delete(`/body-measurements/${measurementToDelete.value.id}`);
        bodyMeasurements.value = bodyMeasurements.value.filter(m => m.id !== measurementToDelete.value.id);
        showDeleteMeasurementDialog.value = false;
        measurementToDelete.value = null;
    } catch (error) {
        console.error('Error deleting measurement:', error);
        alert('Error al eliminar la medición');
    }
};

const resetMeasurementForm = () => {
    measurementForm.value = {
        measurement_date: new Date(),
        weight: null,
        biceps: null,
        forearm: null,
        chest: null,
        waist: null,
        thigh: null,
        calf: null,
        notes: '',
    };
    editingMeasurement.value = null;
};

// Diet Plan Methods
const getDietPlans = async () => {
    loadingDietPlans.value = true;
    try {
        const response = await axios.get('/calories/diet-plans');
        savedDietPlans.value = response.data;
    } catch (error) {
        console.error('Error loading diet plans:', error);
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: 'No se pudieron cargar las planificaciones',
            life: 3000
        });
    } finally {
        loadingDietPlans.value = false;
    }
};

const saveDietPlan = async () => {
    if (!saveDietPlanForm.value.name) {
        toast.add({
            severity: 'warn',
            summary: 'Atención',
            detail: 'Por favor ingresa un nombre para la planificación',
            life: 3000
        });
        return;
    }

    savingDietPlan.value = true;
    try {
        // Prepare items array with food_id and quantity for items with quantity > 0
        const items = dietItems.value
            .filter(item => item.quantity > 0)
            .map(item => ({
                food_id: item.food_id,
                quantity: item.quantity
            }));

        const payload = {
            name: saveDietPlanForm.value.name,
            items: items,
            total_calories: dietTotals.value.calories,
            total_protein: dietTotals.value.protein,
            total_carbs: dietTotals.value.carbs,
            total_fat: dietTotals.value.fat
        };

        await axios.post('/calories/diet-plans', payload);

        toast.add({
            severity: 'success',
            summary: 'Éxito',
            detail: 'Planificación guardada correctamente',
            life: 3000
        });

        // Reset form and close dialog
        saveDietPlanForm.value.name = '';
        showSaveDietPlanDialog.value = false;

        // Reload plans
        await getDietPlans();
    } catch (error) {
        console.error('Error saving diet plan:', error);
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: 'No se pudo guardar la planificación',
            life: 3000
        });
    } finally {
        savingDietPlan.value = false;
    }
};

const loadDietPlan = (plan) => {
    // Reset all quantities first
    dietItems.value.forEach(item => {
        item.quantity = 0;
    });

    // Update quantities from plan
    plan.items.forEach(planItem => {
        const dietItem = dietItems.value.find(item => item.food_id === planItem.food_id);
        if (dietItem) {
            dietItem.quantity = planItem.quantity;
        }
    });

    toast.add({
        severity: 'success',
        summary: 'Planificación Cargada',
        detail: `"${plan.name}" se ha cargado en el planificador`,
        life: 3000
    });
};

const setActiveDietPlan = async (plan) => {
    try {
        await axios.post(`/calories/diet-plans/${plan.id}/activate`);

        // Update local state - deactivate all and activate selected
        savedDietPlans.value.forEach(p => {
            p.is_active = p.id === plan.id;
        });

        toast.add({
            severity: 'success',
            summary: 'Planificación Activada',
            detail: `"${plan.name}" es ahora tu planificación activa`,
            life: 3000
        });
    } catch (error) {
        console.error('Error activating diet plan:', error);
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: 'No se pudo activar la planificación',
            life: 3000
        });
    }
};

const confirmDeleteDietPlan = (plan) => {
    dietPlanToDelete.value = plan;
    showDeleteDietPlanDialog.value = true;
};

const deleteDietPlan = async () => {
    if (!dietPlanToDelete.value) return;

    try {
        await axios.delete(`/calories/diet-plans/${dietPlanToDelete.value.id}`);

        toast.add({
            severity: 'success',
            summary: 'Eliminado',
            detail: 'Planificación eliminada correctamente',
            life: 3000
        });

        showDeleteDietPlanDialog.value = false;
        dietPlanToDelete.value = null;

        // Reload plans
        await getDietPlans();
    } catch (error) {
        console.error('Error deleting diet plan:', error);
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: 'No se pudo eliminar la planificación',
            life: 3000
        });
    }
};

// Load meal plans and measurements on mount
onMounted(() => {
    if (props.calorieGoal) {
        loadMealPlans();
        getDietPlans();
    }
    getMeasurements();
    initializeDietItems();
});
</script>
